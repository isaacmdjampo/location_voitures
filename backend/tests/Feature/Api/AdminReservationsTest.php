<?php

use App\Mail\ReservationAnnulee;
use App\Mail\ReservationConfirmee;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/*
| Espace agence. Horloge figée le lundi 1er mars 2027 à 10 h.
| Toyota Corolla du mercredi 3 mars 10 h au samedi 6 mars 10 h (99 750 FCFA).
*/
beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2027-03-01 10:00'));
    $this->admin = User::where('email', 'admin@locavia.test')->first();
    $r = $this->postJson('/api/reservations', [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00',
        'client_prenom' => 'Ibrahim', 'client_nom' => 'Touré', 'client_email' => 'ibrahim@example.test',
        'client_telephone' => '+225 07 45 67 89 01', 'client_date_naissance' => '1988-02-02', 'accepte_conditions' => true,
    ])->assertCreated();
    $this->ref = $r->json('data.reference');
    app('auth')->forgetGuards();
});

function enAdmin()
{
    return test()->actingAs(test()->admin, 'sanctum');
}

it('réserve l\'espace agence aux administrateurs', function () {
    $this->getJson('/api/admin/tableau-de-bord')->assertUnauthorized();
    $this->actingAs(User::where('email', 'client@locavia.test')->first(), 'sanctum')
        ->getJson('/api/admin/reservations')->assertForbidden();
});

it('liste, filtre et recherche les réservations', function () {
    $r = enAdmin()->getJson('/api/admin/reservations?vue=a_payer')->assertOk();
    expect(collect($r->json('data'))->pluck('reference'))->toContain($this->ref)
        ->and($r->json('compteurs.a_payer'))->toBeGreaterThanOrEqual(1)
        ->and($r->json('data.0.actions.encaisser'))->toBeTrue();

    foreach (['Ibrahim Touré', 'ibrahim@example', '07 45 67 89', strtolower($this->ref), 'Corolla'] as $recherche) {
        expect(collect($this->getJson('/api/admin/reservations?q='.urlencode($recherche))->json('data'))->pluck('reference'))
            ->toContain($this->ref);
    }
    expect($this->getJson('/api/admin/reservations?q=personne-inconnue')->json('meta.total'))->toBe(0);
});

it('affiche la fiche complète d\'une réservation', function () {
    enAdmin()->getJson('/api/admin/reservations/'.strtolower($this->ref))->assertOk()
        ->assertJsonPath('data.reference', $this->ref)
        ->assertJsonPath('data.vehicule.nom', 'Toyota Corolla')
        ->assertJsonPath('data.agence_depart.nom', Vehicule::where('slug', 'toyota-corolla')->first()->agence->nom)
        ->assertJsonPath('data.conducteur.date_naissance', '1988-02-02')
        ->assertJsonStructure(['data' => ['vehicule_admin' => ['immatriculation', 'kilometrage'], 'historique_paiements', 'assurance', 'actions']]);

    $this->getJson('/api/admin/reservations/LCV-INCONNU')->assertNotFound();
});

it('encaisse un paiement au comptoir et confirme la réservation', function () {
    enAdmin()->postJson("/api/admin/reservations/{$this->ref}/encaisser", [])->assertStatus(422)->assertJsonValidationErrors('methode');

    $this->postJson("/api/admin/reservations/{$this->ref}/encaisser", ['methode' => 'especes', 'note' => 'Reçu n° 42'])
        ->assertOk()->assertJsonPath('data.statut', 'confirmee')->assertJsonPath('data.statut_paiement', 'paye')
        ->assertJsonPath('data.historique_paiements.0.methode_libelle', 'Espèces');

    expect(Paiement::where('fournisseur', 'agence')->where('methode', 'especes')->value('montant'))->toBe(99750);
    Mail::assertQueued(ReservationConfirmee::class);

    $this->postJson("/api/admin/reservations/{$this->ref}/encaisser", ['methode' => 'tpe'])
        ->assertStatus(422)->assertJsonPath('errors.action.0', 'Cette réservation est déjà payée.');
});

it('gère la remise des clés puis le retour du véhicule', function () {
    enAdmin()->postJson("/api/admin/reservations/{$this->ref}/encaisser", ['methode' => 'tpe'])->assertOk();

    // Trop tôt : le départ est mercredi
    $this->postJson("/api/admin/reservations/{$this->ref}/demarrer", ['km' => 42000, 'carburant' => 4])
        ->assertStatus(422)->assertJsonPath('errors.action.0', 'Le départ est prévu le 03/03/2027 : la remise des clés se fait le jour même.');

    $this->travelTo(Carbon::parse('2027-03-03 09:45'));
    expect(collect($this->getJson('/api/admin/reservations?vue=departs_du_jour')->json('data'))->pluck('reference'))->toContain($this->ref);
    $this->postJson("/api/admin/reservations/{$this->ref}/demarrer", ['carburant' => 4])->assertStatus(422)->assertJsonValidationErrors('km');
    $this->postJson("/api/admin/reservations/{$this->ref}/demarrer", ['km' => 42000, 'carburant' => 4, 'remarques' => 'Rayure pare-choc arrière'])
        ->assertOk()->assertJsonPath('data.statut', 'en_cours')->assertJsonPath('data.etat_des_lieux.km_depart', 42000)
        ->assertJsonPath('data.actions.terminer', true);

    // Retour en retard : la location apparaît dans « en retard »
    $this->travelTo(Carbon::parse('2027-03-06 12:00'));
    expect(collect($this->getJson('/api/admin/reservations?vue=en_retard')->json('data'))->pluck('reference'))->toContain($this->ref)
        ->and(collect($this->getJson('/api/admin/tableau-de-bord')->json('aujourdhui.retards'))->pluck('reference'))->toContain($this->ref);

    $this->postJson("/api/admin/reservations/{$this->ref}/terminer", ['km' => 41000, 'carburant' => 2])
        ->assertStatus(422)->assertJsonPath('errors.action.0', 'Le kilométrage de retour ne peut pas être inférieur à celui du départ (42000 km).');
    $this->postJson("/api/admin/reservations/{$this->ref}/terminer", ['km' => 42640, 'carburant' => 3])
        ->assertOk()->assertJsonPath('data.statut', 'terminee')->assertJsonPath('data.etat_des_lieux.km_parcourus', 640);

    expect(Vehicule::where('slug', 'toyota-corolla')->value('kilometrage'))->toBe(42640);
});

it('annule côté agence, avec ou sans remboursement', function () {
    enAdmin()->postJson("/api/admin/reservations/{$this->ref}/encaisser", ['methode' => 'tpe'])->assertOk();
    $this->postJson("/api/admin/reservations/{$this->ref}/annuler", ['rembourser' => false])->assertStatus(422)->assertJsonValidationErrors('motif');

    // Client absent au départ : annulation sans remboursement, même après l'heure de départ
    $this->travelTo(Carbon::parse('2027-03-03 13:00'));
    $this->postJson("/api/admin/reservations/{$this->ref}/annuler", ['motif' => 'Client absent au rendez-vous', 'rembourser' => false])
        ->assertOk()->assertJsonPath('data.statut', 'annulee')->assertJsonPath('data.statut_paiement', 'paye');

    expect(Reservation::where('reference', $this->ref)->value('motif_annulation'))->toBe('Annulée par l\'agence. Client absent au rendez-vous');
    Mail::assertQueued(ReservationAnnulee::class, fn ($m) => str_contains($m->render(), 'annulée par notre agence')
        && str_contains($m->render(), 'n&#039;est pas remboursé'));
});

it('rembourse intégralement quand l\'agence annule', function () {
    enAdmin()->postJson("/api/admin/reservations/{$this->ref}/encaisser", ['methode' => 'especes'])->assertOk();
    $this->travelTo(Carbon::parse('2027-03-02 18:00')); // dans les 48 h : un client paierait 20 %
    $this->postJson("/api/admin/reservations/{$this->ref}/annuler", ['motif' => 'Véhicule immobilisé', 'rembourser' => true])
        ->assertOk()->assertJsonPath('data.statut_paiement', 'rembourse');
});

it('enregistre les notes internes sans les montrer au client', function () {
    enAdmin()->putJson("/api/admin/reservations/{$this->ref}/notes", ['notes_internes' => 'Client fidèle, offrir le siège bébé'])
        ->assertOk()->assertJsonPath('data.notes_internes', 'Client fidèle, offrir le siège bébé');

    $jeton = Reservation::where('reference', $this->ref)->value('token_acces');
    app('auth')->forgetGuards();
    $this->getJson("/api/reservations/{$this->ref}", ['X-Reservation-Token' => $jeton])->assertOk()->assertJsonMissingPath('data.notes_internes');
});

it('calcule les chiffres du tableau de bord', function () {
    enAdmin()->postJson("/api/admin/reservations/{$this->ref}/encaisser", ['methode' => 'especes'])->assertOk();
    $t = $this->getJson('/api/admin/tableau-de-bord')->assertOk();

    expect($t->json('chiffres.revenus_mois'))->toBe(99750)
        ->and($t->json('chiffres.reservations_mois'))->toBe(1)
        ->and($t->json('serie'))->toHaveCount(30)
        ->and(collect($t->json('serie'))->last())->toMatchArray(['date' => '2027-03-01', 'revenus' => 99750, 'reservations' => 1])
        ->and($t->json('flotte.total'))->toBe(Vehicule::where('actif', true)->count());
});
