<?php

use App\Mail\ReservationAnnulee;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/*
| Espace client et annulation. Horloge figée le lundi 1er mars 2027 à 10 h.
| Toyota Corolla du 3 au 6 mars : 99 750 FCFA. Annulation gratuite jusqu'à 48 h avant, sinon 20 % retenus.
*/
beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2027-03-01 10:00'));
    $this->client = User::factory()->create(['date_naissance' => '1994-05-10']); // compte neuf : aucune réservation de démonstration
});

function reserverPour(?User $user, string $vehicule, string $debut, string $fin): array
{
    if (! $user) {
        app('auth')->forgetGuards(); // réservation faite sans être connecté
    }
    $requete = $user ? test()->actingAs($user, 'sanctum') : test();
    $r = $requete->postJson('/api/reservations', [
        'vehicule' => $vehicule, 'debut' => $debut, 'fin' => $fin,
        'client_prenom' => 'Aïcha', 'client_nom' => 'Koné', 'client_email' => 'aicha@example.test',
        'client_telephone' => '+225 07 12 34 56 78', 'client_date_naissance' => '1994-05-10', 'accepte_conditions' => true,
    ])->assertCreated();

    return ['ref' => $r->json('data.reference'), 'jeton' => ['X-Reservation-Token' => $r->json('acces.token')]];
}

function payerReservation(array $r): void
{
    $p = test()->postJson("/api/reservations/{$r['ref']}/paiements", ['methode' => 'wave', 'telephone' => '0112345678'], $r['jeton'])->json('paiement.reference');
    test()->postJson("/api/paiements/{$p}/confirmer", [], $r['jeton'])->assertOk();
}

it('réserve l\'espace client aux personnes connectées', function () {
    $this->getJson('/api/compte/reservations')->assertUnauthorized();
});

it('range les réservations du compte en à venir, passées et annulées', function () {
    $payee = reserverPour($this->client, 'toyota-corolla', '2027-03-03 10:00', '2027-03-06 10:00');
    payerReservation($payee);
    $attente = reserverPour($this->client, 'hyundai-tucson', '2027-03-10 10:00', '2027-03-12 10:00');
    $annulee = reserverPour($this->client, 'kia-sportage', '2027-03-20 10:00', '2027-03-22 10:00');
    $this->postJson("/api/reservations/{$annulee['ref']}/annuler", [], $annulee['jeton'])->assertOk();
    reserverPour(null, 'renault-clio', '2027-03-05 10:00', '2027-03-07 10:00'); // autre personne, sans compte

    $r = $this->actingAs($this->client, 'sanctum')->getJson('/api/compte/reservations')->assertOk();
    expect($r->json('compteurs'))->toBe(['a_venir' => 2, 'passees' => 0, 'annulees' => 1])
        ->and(collect($r->json('data'))->pluck('reference')->all())->toBe([$payee['ref'], $attente['ref']])
        ->and($r->json('prochaine.reference'))->toBe($payee['ref']); // seule une réservation confirmée est un « prochain départ »

    $annulees = $this->getJson('/api/compte/reservations?onglet=annulees')->assertOk();
    expect($annulees->json('data.0.reference'))->toBe($annulee['ref']);

    // Une semaine plus tard : la location est passée, la réservation non payée a expiré.
    $this->travelTo(Carbon::parse('2027-03-08 10:00'));
    expect($this->getJson('/api/compte/reservations')->json('compteurs'))->toBe(['a_venir' => 0, 'passees' => 1, 'annulees' => 2]);
});

it('annule gratuitement une réservation non payée', function () {
    $r = reserverPour(null, 'toyota-corolla', '2027-03-03 10:00', '2027-03-06 10:00');
    $suivi = $this->getJson("/api/reservations/{$r['ref']}", $r['jeton'])->assertOk();
    expect($suivi->json('data.annulation'))->toMatchArray(['possible' => true, 'gratuite' => true, 'frais' => 0, 'remboursement' => 0]);

    $this->postJson("/api/reservations/{$r['ref']}/annuler", ['motif' => 'Changement de programme'], $r['jeton'])
        ->assertOk()->assertJsonPath('message', 'Réservation annulée.')
        ->assertJsonPath('data.statut', 'annulee')->assertJsonPath('data.payable', false)
        ->assertJsonPath('data.annulation.possible', false);

    expect(Reservation::where('reference', $r['ref'])->value('motif_annulation'))->toBe('Annulée par le client. Changement de programme');
    Mail::assertQueued(ReservationAnnulee::class, fn ($m) => str_contains($m->render(), 'vous ne devez rien'));

    // La voiture est de nouveau libre sur ces dates
    reserverPour(null, 'toyota-corolla', '2027-03-03 10:00', '2027-03-06 10:00');
});

it('rembourse intégralement jusqu\'à 48 h avant le départ', function () {
    $r = reserverPour(null, 'toyota-corolla', '2027-03-04 10:00', '2027-03-07 10:00');
    payerReservation($r);

    $this->postJson("/api/reservations/{$r['ref']}/annuler", [], $r['jeton'])->assertOk()
        ->assertJsonPath('message', "Réservation annulée. Remboursement de 99\u{202F}750\u{202F}FCFA en cours.")
        ->assertJsonPath('data.statut_paiement', 'rembourse')
        ->assertJsonPath('data.paiements.0.statut', 'rembourse');

    Mail::assertQueued(ReservationAnnulee::class, fn ($m) => str_contains($m->render(), 'Remboursement intégral'));
});

it('retient 20 % en cas d\'annulation tardive', function () {
    $r = reserverPour(null, 'toyota-corolla', '2027-03-03 10:00', '2027-03-06 10:00');
    payerReservation($r);
    $this->travelTo(Carbon::parse('2027-03-02 12:00')); // moins de 48 h avant le départ

    expect($this->getJson("/api/reservations/{$r['ref']}", $r['jeton'])->json('data.annulation'))
        ->toMatchArray(['possible' => true, 'gratuite' => false, 'montant_paye' => 99750, 'frais' => 19950, 'remboursement' => 79800]);

    $this->postJson("/api/reservations/{$r['ref']}/annuler", [], $r['jeton'])->assertOk()
        ->assertJsonPath('data.statut_paiement', 'partiellement_rembourse');
    $paiement = Paiement::whereHas('reservation', fn ($q) => $q->where('reference', $r['ref']))->where('statut', 'reussi')->first();
    expect($paiement->donnees['rembourse'])->toBe(79800);
    Mail::assertQueued(ReservationAnnulee::class, fn ($m) => str_contains($m->render(), 'Annulation tardive'));
});

it('refuse d\'annuler deux fois, après le départ, ou sans le lien', function () {
    $r = reserverPour(null, 'toyota-corolla', '2027-03-03 10:00', '2027-03-06 10:00');
    $this->postJson("/api/reservations/{$r['ref']}/annuler")->assertNotFound();

    $this->postJson("/api/reservations/{$r['ref']}/annuler", [], $r['jeton'])->assertOk();
    $this->postJson("/api/reservations/{$r['ref']}/annuler", [], $r['jeton'])
        ->assertStatus(422)->assertJsonPath('errors.annulation.0', 'Cette réservation est déjà annulée.');

    $r2 = reserverPour(null, 'hyundai-tucson', '2027-03-03 10:00', '2027-03-06 10:00');
    payerReservation($r2);
    $this->travelTo(Carbon::parse('2027-03-03 11:00'));
    $this->postJson("/api/reservations/{$r2['ref']}/annuler", [], $r2['jeton'])
        ->assertStatus(422)->assertJsonPath('errors.annulation.0', 'L\'heure de départ est passée : contactez l\'agence.');
});

it('laisse le titulaire du compte annuler sans le lien', function () {
    $r = reserverPour($this->client, 'toyota-corolla', '2027-03-03 10:00', '2027-03-06 10:00');
    $this->actingAs($this->client, 'sanctum')->postJson("/api/reservations/{$r['ref']}/annuler")->assertOk();
});
