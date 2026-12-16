<?php

use App\Models\Agence;
use App\Models\CodePromo;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;

/*
| Horloge figée un lundi à 10 h (Africa/Abidjan) pour que les règles d'horaires soient testables.
| Toyota Corolla : agence du Plateau (lun-ven 07:00-21:00, dim 09:00-18:00), 35 000 FCFA/jour, caution 200 000.
*/
beforeEach(fn () => $this->travelTo(Carbon::parse('2027-03-01 10:00')));

function devis(array $donnees = []): array
{
    return test()->postJson('/api/devis', $donnees + [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00',
    ])->assertOk()->json('data');
}

function reserver(array $donnees = [])
{
    return test()->postJson('/api/reservations', $donnees + [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00',
        'client_prenom' => 'Koffi', 'client_nom' => 'Brou', 'client_email' => 'Koffi.Brou@Example.test',
        'client_telephone' => '+225 07 12 34 56 78', 'client_date_naissance' => '1990-01-01',
        'accepte_conditions' => true,
    ]);
}

it('calcule un devis simple avec la remise de durée', function () {
    $d = devis();

    expect($d['nb_jours'])->toBe(3)
        ->and($d['mode'])->toBe('reservation')
        ->and($d['montants']['sous_total_location'])->toBe(105000)
        ->and($d['montants']['remise_duree'])->toBe(5250)       // −5 % dès 3 jours
        ->and($d['assurance']['code'])->toBe('essentielle')      // formule incluse par défaut
        ->and($d['total'])->toBe(99750)
        ->and($d['caution'])->toBe(200000)
        ->and($d['disponible'])->toBeTrue()
        ->and($d['erreurs'])->toBe([])
        ->and($d['prochaine_remise'])->toBe(['jours_min' => 7, 'jours_manquants' => 4, 'pourcentage' => 10]);
    expect(collect($d['lignes'])->sum('montant'))->toBe($d['total']);
});

it('additionne options, protection et code promo', function () {
    $d = devis([
        'fin' => '2027-03-10 10:00', // 7 jours → −10 %
        'extras' => [['code' => 'gps', 'quantite' => 1], ['code' => 'siege_bebe', 'quantite' => 2]],
        'assurance' => 'confort',
        'code_promo' => ' weekend ',
    ]);

    expect($d['nb_jours'])->toBe(7)
        ->and($d['montants']['remise_duree'])->toBe(24500)
        ->and($d['montants']['total_extras'])->toBe(14000 + 42000)   // GPS 2 000 × 7 ; sièges 3 000 × 7 × 2
        ->and($d['montants']['total_assurance'])->toBe(52500)
        ->and($d['montants']['remise_promo'])->toBe(5000)
        ->and($d['code_promo']['code'])->toBe('WEEKEND')
        ->and($d['total'])->toBe(245000 - 24500 + 56000 + 52500 - 5000)
        ->and($d['economies'])->toBe(29500);
    expect(collect($d['lignes'])->sum('montant'))->toBe($d['total']);
});

it('plafonne les options par jour et refuse les quantités excessives', function () {
    $d = devis(['fin' => '2027-03-17 10:00', 'extras' => [['code' => 'gps', 'quantite' => 1]]]); // 14 jours
    expect($d['montants']['total_extras'])->toBe(20000); // plafond GPS

    $d = devis(['extras' => [['code' => 'gps', 'quantite' => 3]]]);
    expect($d['erreurs']['extras'])->toContain('1 maximum');
});

it('compte les jours par tranches de 24 h avec une tolérance', function () {
    expect(devis(['fin' => '2027-03-06 10:30'])['nb_jours'])->toBe(3)
        ->and(devis(['fin' => '2027-03-06 12:00'])['nb_jours'])->toBe(4)
        ->and(devis(['debut' => '2027-03-03 10:00', 'fin' => '2027-03-03 16:00'])['nb_jours'])->toBe(1);
});

it('distingue louer aujourd\'hui et réserver', function () {
    $d = devis(['debut' => '2027-03-01 11:30', 'fin' => '2027-03-02 11:30', 'mode' => 'location']);
    expect($d['mode'])->toBe('location')->and($d['erreurs'])->toBe([]);

    $d = devis(['mode' => 'location']); // départ le 3 : ce n'est pas une location immédiate
    expect($d['erreurs']['debut'])->toContain('Réserver');

    $d = devis(['debut' => '2027-03-01 10:20', 'fin' => '2027-03-02 10:20']);
    expect($d['erreurs']['debut'])->toContain('60 minutes');
});

it('respecte les horaires des agences', function () {
    // Dimanche 7 mars, retour à 19 h : le Plateau ferme à 18 h le dimanche.
    $d = devis(['fin' => '2027-03-07 19:00']);
    expect($d['erreurs']['fin'])->toContain('09:00 à 18:00');

    // Retour à l'aéroport (ouvert 24 h/24) : accepté, avec les frais de retour dans une autre agence.
    $aeroport = Agence::where('type', 'aeroport')->first();
    $d = devis(['fin' => '2027-03-07 19:00', 'agence_retour_id' => $aeroport->id]);
    expect($d['erreurs'])->toBe([])
        ->and($d['montants']['frais_retour'])->toBe(10000);
});

it('gère la livraison à domicile et le chauffeur', function () {
    $d = devis(['debut' => '2027-03-01 11:30', 'fin' => '2027-03-02 11:30', 'livraison' => true, 'adresse_livraison' => 'Cocody Angré']);
    expect($d['erreurs']['debut'])->toContain('120 minutes');

    $d = devis(['livraison' => true, 'adresse_livraison' => 'Cocody Angré', 'recuperation' => true, 'adresse_recuperation' => 'Cocody Angré', 'avec_chauffeur' => true]);
    expect($d['montants']['frais_livraison'])->toBe(5000)
        ->and($d['montants']['frais_retour'])->toBe(5000)
        ->and($d['montants']['total_chauffeur'])->toBe(20000 * 3)
        ->and($d['avec_chauffeur'])->toBeTrue();

    $this->postJson('/api/devis', ['vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00', 'livraison' => true])
        ->assertStatus(422)->assertJsonPath('errors.adresse_livraison.0', "Indiquez l'adresse où vous livrer le véhicule.");

    Vehicule::where('slug', 'toyota-corolla')->update(['chauffeur_disponible' => false]);
    expect(devis(['avec_chauffeur' => true])['erreurs']['avec_chauffeur'])->toContain('pas proposé avec chauffeur');
});

it('signale un code promo invalide sans bloquer le devis', function () {
    $d = devis(['code_promo' => 'FAUX']);
    expect($d['erreurs']['code_promo'])->toBe("Ce code promo n'existe pas.")->and($d['total'])->toBe(99750);

    $d = devis(['debut' => '2027-03-03 10:00', 'fin' => '2027-03-04 10:00', 'code_promo' => 'WEEKEND']); // 35 000 < 50 000
    expect($d['erreurs']['code_promo'])->toContain('50 000 FCFA');
});

it('crée une réservation sans compte en recalculant les prix', function () {
    $r = reserver([
        'total' => 1, 'prix_jour' => 1, // ignorés : le serveur recalcule
        'extras' => [['code' => 'gps', 'quantite' => 1]],
        'code_promo' => 'BIENVENUE10',
    ])->assertCreated();

    $ref = $r->json('data.reference');
    expect($ref)->toMatch('/^LCV-[2-9A-HJ-NP-Z]{6}$/')
        ->and($r->json('data.statut'))->toBe('en_attente')
        ->and($r->json('data.total'))->toBe(105000 - 5250 + 6000 - 9975)
        ->and($r->json('data.conducteur.email'))->toBe('koffi.brou@example.test')
        ->and($r->json('data.a_payer_avant'))->toBe(now()->addMinutes(30)->toIso8601String())
        ->and($r->json('acces.lien'))->toContain("/ma-reservation/{$ref}?t=")
        ->and($r->json('data'))->not->toHaveKey('token_acces');

    $reservation = Reservation::where('reference', $ref)->first();
    expect($reservation->user_id)->toBeNull()
        ->and($reservation->extras)->toHaveCount(1)
        ->and(CodePromo::where('code', 'BIENVENUE10')->value('utilisations'))->toBe(1);
});

it('empêche deux réservations sur la même voiture (avec temps de préparation)', function () {
    reserver()->assertCreated();

    reserver(['debut' => '2027-03-04 10:00', 'fin' => '2027-03-05 10:00'])
        ->assertStatus(422)->assertJsonPath('errors.vehicule.0', "Ce véhicule est déjà loué sur ces dates. Essayez d'autres dates ou un modèle similaire.");
    reserver(['debut' => '2027-03-06 11:00', 'fin' => '2027-03-07 11:00'])->assertStatus(422); // moins de 2 h de préparation
    reserver(['debut' => '2027-03-06 12:00', 'fin' => '2027-03-07 12:00'])->assertCreated();
});

it('libère la voiture si la réservation n\'est pas payée à temps', function () {
    $ref = reserver()->assertCreated()->json('data.reference');
    expect(devis()['disponible'])->toBeFalse();

    $this->travel(31)->minutes();
    expect(devis()['disponible'])->toBeTrue(); // libre même avant le passage de la tâche planifiée

    $this->artisan('reservations:expirer')->assertSuccessful();
    expect(Reservation::where('reference', $ref)->value('statut')->value)->toBe('annulee');
});

it('vérifie l\'âge et l\'ancienneté du permis, sauf avec chauffeur', function () {
    $premium = ['vehicule' => 'mercedes-glc']; // 25 ans et 3 ans de permis minimum

    reserver($premium + ['client_date_naissance' => '2005-01-01'])
        ->assertStatus(422)->assertJsonPath('errors.client_date_naissance.0', "Le conducteur doit avoir au moins 25 ans pour ce véhicule. Vous pouvez choisir l'option avec chauffeur.");
    reserver($premium + ['client_date_naissance' => '1990-01-01', 'permis_obtenu_le' => '2025-06-01'])
        ->assertStatus(422)->assertJsonValidationErrors('permis_obtenu_le');
    reserver(['vehicule' => 'toyota-corolla', 'client_date_naissance' => null])
        ->assertStatus(422)->assertJsonPath('errors.client_date_naissance.0', 'Indiquez la date de naissance du conducteur.');

    reserver($premium + ['client_date_naissance' => '2005-01-01', 'avec_chauffeur' => true])->assertCreated();
});

it('valide le formulaire en français', function () {
    reserver(['accepte_conditions' => false, 'client_telephone' => 'abc'])
        ->assertStatus(422)
        ->assertJsonPath('errors.accepte_conditions.0', 'Vous devez accepter les conditions de location.')
        ->assertJsonPath('errors.client_telephone.0', 'Indiquez un numéro de téléphone valide (ex. +225 07 00 00 00 00).');

    $this->postJson('/api/devis', ['vehicule' => 'voiture-imaginaire', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-04 10:00'])
        ->assertNotFound()->assertJsonPath('message', 'Véhicule introuvable.');
});

it('respecte la limite d\'utilisation d\'un code promo', function () {
    CodePromo::create(['code' => 'UNEFOIS', 'type' => 'montant', 'valeur' => 1000, 'utilisations_max' => 1, 'actif' => true]);

    reserver(['code_promo' => 'unefois'])->assertCreated();
    reserver(['code_promo' => 'UNEFOIS', 'debut' => '2027-03-10 10:00', 'fin' => '2027-03-12 10:00'])
        ->assertStatus(422)->assertJsonValidationErrors('code_promo');
});

it('complète la réservation depuis le profil du client connecté', function () {
    $client = User::where('email', 'client@locavia.test')->first();
    Sanctum::actingAs($client);

    $r = $this->postJson('/api/reservations', [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00', 'accepte_conditions' => true,
    ])->assertCreated();

    expect($r->json('data.conducteur.prenom'))->toBe('Aïcha')
        ->and(Reservation::where('reference', $r->json('data.reference'))->value('user_id'))->toBe($client->id);

    $this->getJson('/api/reservations/'.$r->json('data.reference'))->assertOk()->assertJsonPath('data.vehicule.slug', 'toyota-corolla');
});

it('protège le suivi d\'une réservation', function () {
    $r = reserver()->assertCreated();
    $ref = $r->json('data.reference');
    $token = $r->json('acces.token');

    $this->getJson("/api/reservations/{$ref}")->assertNotFound();
    $this->getJson("/api/reservations/{$ref}?t=mauvais-jeton")->assertNotFound();
    $this->getJson("/api/reservations/{$ref}?t={$token}")->assertOk()->assertJsonPath('data.reference', $ref);
    $this->getJson('/api/reservations/'.strtolower($ref), ['X-Reservation-Token' => $token])->assertOk();
    $this->getJson('/api/reservations/LCV-ZZZZZZ?t='.$token)->assertNotFound();

    Sanctum::actingAs(User::where('email', 'client@locavia.test')->first()); // un autre client
    $this->getJson("/api/reservations/{$ref}")->assertNotFound();
    Sanctum::actingAs(User::where('email', 'admin@locavia.test')->first());
    $this->getJson("/api/reservations/{$ref}")->assertOk();
});

it('a un compteur de limite propre à chaque usage', function () {
    // Les devis recalculés pendant la saisie ne doivent pas épuiser le quota des réservations.
    for ($i = 0; $i < 12; $i++) {
        devis();
    }
    reserver()->assertCreated();

    // Les réservations, elles, restent limitées à 10 par minute.
    for ($i = 0; $i < 9; $i++) {
        reserver(['accepte_conditions' => false])->assertStatus(422);
    }
    reserver(['accepte_conditions' => false])->assertStatus(429);
});
