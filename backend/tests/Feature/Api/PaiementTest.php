<?php

use App\Models\Paiement;
use App\Models\Reservation;
use Illuminate\Support\Carbon;

/*
| Paiement simulé. Horloge figée un lundi à 10 h ; réservation de la Toyota Corolla
| du 3 au 6 mars (3 jours → 99 750 FCFA).
*/
beforeEach(function () {
    $this->travelTo(Carbon::parse('2027-03-01 10:00'));
    $r = $this->postJson('/api/reservations', [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00',
        'client_prenom' => 'Koffi', 'client_nom' => 'Brou', 'client_email' => 'koffi@example.test',
        'client_telephone' => '+225 07 12 34 56 78', 'client_date_naissance' => '1990-01-01', 'accepte_conditions' => true,
    ])->assertCreated();
    $this->ref = $r->json('data.reference');
    $this->jeton = ['X-Reservation-Token' => $r->json('acces.token')];
});

function initier(array $donnees, ?array $entetes = null)
{
    return test()->postJson('/api/reservations/'.test()->ref.'/paiements', $donnees, $entetes ?? test()->jeton);
}

function confirmer(string $paiement, array $saisie = [], ?array $entetes = null)
{
    return test()->postJson("/api/paiements/{$paiement}/confirmer", $saisie, $entetes ?? test()->jeton);
}

it('paie avec Orange Money et confirme la réservation', function () {
    $r = initier(['methode' => 'orange_money', 'telephone' => '+225 07 12 34 56 45', 'montant' => 1])->assertCreated();
    expect($r->json('paiement.etape'))->toBe('code')
        ->and($r->json('paiement.montant'))->toBe(99750)          // le montant vient de la réservation
        ->and($r->json('paiement.telephone'))->toBe('07 •• •• •• 45')
        ->and($r->json('message'))->toContain('#144*82#')
        ->and($r->json('paiement.demo'))->toContain('0000');

    $c = confirmer($r->json('paiement.reference'), ['code' => '4821'])->assertOk();
    expect($c->json('data.statut'))->toBe('confirmee')
        ->and($c->json('data.statut_paiement'))->toBe('paye')
        ->and($c->json('data.payable'))->toBeFalse()
        ->and($c->json('data.a_payer_avant'))->toBeNull()
        ->and($c->json('data.paiements.0.methode_libelle'))->toBe('Orange Money')
        ->and($c->json('data.paiements.0.telephone'))->toBe('07 •• •• •• 45');

    $reservation = Reservation::where('reference', $this->ref)->first();
    expect($reservation->confirmee_le)->not->toBeNull()->and($reservation->expire_le)->toBeNull();

    // Pas de double paiement
    confirmer($r->json('paiement.reference'), ['code' => '4821'])->assertStatus(422)->assertJsonPath('errors.paiement.0', 'Cette réservation est déjà payée.');
    initier(['methode' => 'wave', 'telephone' => '0712345678'])->assertStatus(422)->assertJsonPath('errors.paiement.0', 'Cette réservation est déjà payée.');
});

it('vérifie que le numéro correspond à l\'opérateur', function () {
    initier(['methode' => 'orange_money', 'telephone' => '05 12 34 56 78'])
        ->assertStatus(422)->assertJsonPath('errors.telephone.0', 'Ce numéro ne correspond pas à Orange Money : il doit commencer par 07.');
    initier(['methode' => 'mtn_momo', 'telephone' => '0512'])
        ->assertStatus(422)->assertJsonPath('errors.telephone.0', 'Indiquez votre numéro à 10 chiffres (ex. 07 00 00 00 00).');
    initier(['methode' => 'paypal'])->assertStatus(422)->assertJsonPath('errors.methode.0', "Ce moyen de paiement n'est pas proposé.");
    initier(['methode' => 'moov_money', 'telephone' => '00225 01 02 03 04 05'])->assertCreated();
});

it('garde la réservation en attente après un refus, et permet de réessayer', function () {
    $p = initier(['methode' => 'orange_money', 'telephone' => '0712345645'])->json('paiement.reference');
    confirmer($p, ['code' => '0000'])->assertStatus(422)->assertJsonPath('errors.code.0', 'Paiement refusé par Orange Money : solde insuffisant.');
    expect(Paiement::where('reference', $p)->value('statut'))->toBe('en_attente')
        ->and(Reservation::where('reference', $this->ref)->value('statut')->value)->toBe('en_attente');

    // Une saisie incomplète ne compte pas comme un essai ; au 3e refus, la demande est close
    confirmer($p, ['code' => '12'])->assertStatus(422)->assertJsonPath('errors.code.0', 'Le code de paiement compte 4 chiffres.');
    confirmer($p, ['code' => '0000'])->assertStatus(422)->assertJsonValidationErrors('code');
    confirmer($p, ['code' => '0000'])->assertStatus(422)->assertJsonValidationErrors('paiement');
    expect(Paiement::where('reference', $p)->value('statut'))->toBe('echoue');

    // Un numéro MTN qui finit par 00 simule un refus de l'opérateur
    $p2 = initier(['methode' => 'mtn_momo', 'telephone' => '0512345600'])->json('paiement.reference');
    confirmer($p2)->assertStatus(422)->assertJsonValidationErrors('paiement');

    // Nouvelle tentative : Wave accepte
    $p3 = initier(['methode' => 'wave', 'telephone' => '0112345678'])->assertCreated()->json('paiement.reference');
    expect(Paiement::where('reference', $p2)->value('statut'))->toBe('echoue');
    confirmer($p3)->assertOk()->assertJsonPath('data.statut', 'confirmee');
});

it('accepte un nouveau code sur la même demande après un refus', function () {
    $p = initier(['methode' => 'orange_money', 'telephone' => '0712345645'])->json('paiement.reference');
    confirmer($p, ['code' => '0000'])->assertStatus(422);
    confirmer($p, ['code' => '4821'])->assertOk()->assertJsonPath('data.statut', 'confirmee');
    expect(Paiement::where('reference', $p)->value('statut'))->toBe('reussi');
});

it('abandonne une demande en cours quand on en lance une autre', function () {
    $p1 = initier(['methode' => 'mtn_momo', 'telephone' => '0512345678'])->json('paiement.reference');
    initier(['methode' => 'carte'])->assertCreated();

    expect(Paiement::where('reference', $p1)->value('statut'))->toBe('abandonne');
    confirmer($p1)->assertStatus(422)->assertJsonPath('errors.paiement.0', "Cette demande de paiement n'est plus valable. Recommencez le paiement.");
});

it('accepte les cartes de test et refuse les autres cas', function () {
    $carte = fn () => initier(['methode' => 'carte'])->assertCreated()->json('paiement.reference');

    confirmer($carte(), ['numero' => '4242 4242 4242 4241', 'expiration' => '12/30', 'cvc' => '123'])->assertJsonPath('errors.numero.0', 'Ce numéro de carte est invalide. Vérifiez les 16 chiffres.');
    confirmer($carte(), ['numero' => '4242424242424242', 'expiration' => '01/27', 'cvc' => '123'])->assertJsonPath('errors.expiration.0', 'Cette carte a expiré.');
    confirmer($carte(), ['numero' => '4242424242424242', 'expiration' => '12/30', 'cvc' => '1'])->assertJsonValidationErrors('cvc');
    confirmer($carte(), ['numero' => '4000 0000 0000 0002', 'expiration' => '12/30', 'cvc' => '123'])->assertJsonPath('errors.numero.0', 'Carte refusée par votre banque. Essayez une autre carte ou le Mobile Money.');

    $ok = confirmer($carte(), ['numero' => '4242 4242 4242 4242', 'expiration' => '12/30', 'cvc' => '123', 'titulaire' => 'KOFFI BROU'])->assertOk();
    expect($ok->json('data.paiements.0.carte'))->toBe('Visa •••• 4242');

    // Le numéro complet et le cryptogramme ne sont jamais enregistrés
    $brut = json_encode(Paiement::all()->map->getAttributes());
    expect($brut)->not->toContain('4242424242424242')->not->toContain('"123"');
});

it('accepte un paiement en retard si la voiture est encore libre', function () {
    $this->travel(45)->minutes();
    $this->artisan('reservations:expirer');
    expect(Reservation::where('reference', $this->ref)->value('statut')->value)->toBe('annulee');

    $this->getJson("/api/reservations/{$this->ref}", $this->jeton)->assertJsonPath('data.payable', true);
    $p = initier(['methode' => 'wave', 'telephone' => '0712345678'])->assertCreated()->json('paiement.reference');
    confirmer($p)->assertOk()->assertJsonPath('data.statut', 'confirmee');
});

it('refuse un paiement en retard si la voiture a été reprise', function () {
    $p = initier(['methode' => 'wave', 'telephone' => '0712345678'])->json('paiement.reference');
    $this->travel(45)->minutes();

    // Quelqu'un d'autre réserve la voiture sur les mêmes dates
    $this->postJson('/api/reservations', [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-04 10:00', 'fin' => '2027-03-05 10:00',
        'client_prenom' => 'Ama', 'client_nom' => 'Kouamé', 'client_email' => 'ama@example.test',
        'client_telephone' => '0102030405', 'client_date_naissance' => '1990-01-01', 'accepte_conditions' => true,
    ])->assertCreated();

    confirmer($p)->assertStatus(422)->assertJsonPath('errors.paiement.0', "Le délai de paiement est dépassé et la voiture a été réservée par quelqu'un d'autre. Aucun montant n'a été débité.");
    expect(Reservation::where('reference', $this->ref)->value('statut_paiement')->value)->toBe('non_paye');
});

it('protège le paiement par le lien de la réservation', function () {
    initier(['methode' => 'wave', 'telephone' => '0712345678'], [])->assertNotFound();
    $p = initier(['methode' => 'wave', 'telephone' => '0712345678'])->json('paiement.reference');
    confirmer($p, [], ['X-Reservation-Token' => 'faux'])->assertNotFound();
    confirmer('PAY-INCONNU', [])->assertNotFound();
});

it('liste les moyens de paiement dans la configuration publique', function () {
    $this->getJson('/api/config')
        ->assertJsonPath('paiement.simulation', true)
        ->assertJsonPath('paiement.moyens.0.code', 'orange_money')
        ->assertJsonPath('paiement.moyens.0.prefixes', ['07'])
        ->assertJsonCount(5, 'paiement.moyens');
});
