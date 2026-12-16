<?php

use App\Models\Reservation;
use App\Models\Vehicule;
use App\Models\VehiculeBlocage;

it('répond sur /api/statut', function () {
    $this->getJson('/api/statut')->assertOk()->assertJson(['statut' => 'ok']);
});

it('liste uniquement les véhicules en ligne, avec pagination', function () {
    $reponse = $this->getJson('/api/vehicules?par_page=5')->assertOk();

    $reponse->assertJsonCount(5, 'data')
        ->assertJsonPath('meta.total', 15) // 16 véhicules dont 1 en maintenance
        ->assertJsonStructure(['data' => [['id', 'slug', 'nom', 'prix_jour', 'caution', 'photo', 'categorie', 'agence', 'disponible']]]);

    expect(collect($reponse->json('data'))->pluck('slug'))->not->toContain('audi-a4');
});

it('filtre par catégorie, prix et transmission', function () {
    $data = $this->getJson('/api/vehicules?categorie=suv&prix_max=60000&transmission=automatique&par_page=48')
        ->assertOk()->json('data');

    expect($data)->not->toBeEmpty();
    foreach ($data as $v) {
        expect($v['categorie']['slug'])->toBe('suv')
            ->and($v['prix_jour'])->toBeLessThanOrEqual(60000)
            ->and($v['transmission'])->toBe('automatique');
    }
});

it('recherche par texte sur la marque et le modèle', function () {
    $this->getJson('/api/vehicules?q=tesla')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.slug', 'tesla-model-3');
});

it('trie par prix croissant et décroissant', function () {
    $asc = collect($this->getJson('/api/vehicules?tri=prix_asc&par_page=48')->json('data'))->pluck('prix_jour');
    $desc = collect($this->getJson('/api/vehicules?tri=prix_desc&par_page=48')->json('data'))->pluck('prix_jour');

    expect($asc->all())->toBe($asc->sort()->values()->all())
        ->and($desc->all())->toBe($desc->sortDesc()->values()->all());
});

it('refuse un tri ou des paramètres invalides', function () {
    $this->getJson('/api/vehicules?tri=nimporte')->assertUnprocessable()->assertJsonValidationErrors('tri');
    $this->getJson('/api/vehicules?par_page=500')->assertUnprocessable()->assertJsonValidationErrors('par_page');
});

it('retire du catalogue un véhicule réservé sur les dates demandées', function () {
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();
    $debut = now()->addDays(10)->setTime(10, 0);
    $fin = $debut->copy()->addDays(3);
    creerReservation($tesla, $debut, $fin);

    // Période qui chevauche la réservation → absente
    $slugs = collect($this->getJson('/api/vehicules?par_page=48&debut='.$debut->copy()->addDay()->format('Y-m-d\TH:i').'&fin='.$fin->copy()->addDay()->format('Y-m-d\TH:i'))
        ->assertOk()->json('data'))->pluck('slug');
    expect($slugs)->not->toContain('tesla-model-3');

    // Période bien après → présente
    $slugs = collect($this->getJson('/api/vehicules?par_page=48&debut='.$fin->copy()->addDays(5)->format('Y-m-d\TH:i').'&fin='.$fin->copy()->addDays(7)->format('Y-m-d\TH:i'))
        ->json('data'))->pluck('slug');
    expect($slugs)->toContain('tesla-model-3');
});

it('respecte le temps de préparation entre deux locations', function () {
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();
    $debut = now()->addDays(10)->setTime(10, 0);
    $fin = $debut->copy()->addDays(2);
    creerReservation($tesla, $debut, $fin);

    // Départ 1 h après le retour : refusé (battement de 2 h)
    $d = $fin->copy()->addHour();
    $this->getJson("/api/vehicules/tesla-model-3/disponibilite?debut={$d->format('Y-m-d\TH:i')}&fin={$d->copy()->addDay()->format('Y-m-d\TH:i')}")
        ->assertOk()->assertJsonPath('disponible', false);

    // Départ 3 h après : accepté
    $d = $fin->copy()->addHours(3);
    $this->getJson("/api/vehicules/tesla-model-3/disponibilite?debut={$d->format('Y-m-d\TH:i')}&fin={$d->copy()->addDay()->format('Y-m-d\TH:i')}")
        ->assertOk()->assertJsonPath('disponible', true);
});

it('ne compte pas les réservations annulées comme occupées', function () {
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();
    $debut = now()->addDays(20)->setTime(10, 0);
    creerReservation($tesla, $debut, $debut->copy()->addDays(2), 'annulee');

    $this->getJson("/api/vehicules/tesla-model-3/disponibilite?debut={$debut->format('Y-m-d\TH:i')}&fin={$debut->copy()->addDay()->format('Y-m-d\TH:i')}")
        ->assertJsonPath('disponible', true);
});

it('tient compte des blocages pour entretien', function () {
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();
    $debut = now()->addDays(30)->setTime(8, 0);
    VehiculeBlocage::create(['vehicule_id' => $tesla->id, 'debut' => $debut, 'fin' => $debut->copy()->addDays(2), 'motif' => 'Révision']);

    $this->getJson("/api/vehicules/tesla-model-3/disponibilite?debut={$debut->format('Y-m-d\TH:i')}&fin={$debut->copy()->addDay()->format('Y-m-d\TH:i')}")
        ->assertJsonPath('disponible', false)
        ->assertJsonFragment(['type' => 'indisponible']);
});

it('distingue Réserver (date future) et Louer (départ aujourd\'hui)', function () {
    $aujourdhui = now()->addHours(2)->min(now()->endOfDay()->subHours(5));
    $demain = now()->addDay()->setTime(10, 0);

    if ($aujourdhui->isSameDay(now()) && $aujourdhui->gte(now()->addHour())) {
        $this->getJson("/api/vehicules/renault-clio/disponibilite?debut={$aujourdhui->format('Y-m-d\TH:i')}&fin={$aujourdhui->copy()->addDay()->format('Y-m-d\TH:i')}")
            ->assertJsonPath('mode', 'location');
    }
    $this->getJson("/api/vehicules/renault-clio/disponibilite?debut={$demain->format('Y-m-d\TH:i')}&fin={$demain->copy()->addDay()->format('Y-m-d\TH:i')}")
        ->assertJsonPath('mode', 'reservation');
});

it('refuse les périodes incohérentes avec un message en français', function () {
    $this->getJson('/api/vehicules?debut=2020-01-01T10:00&fin=2020-01-02T10:00')
        ->assertUnprocessable()->assertJsonValidationErrors('debut');

    $d = now()->addDays(3)->setTime(10, 0);
    $this->getJson("/api/vehicules?debut={$d->format('Y-m-d\TH:i')}&fin={$d->copy()->addHour()->format('Y-m-d\TH:i')}")
        ->assertUnprocessable()->assertJsonPath('errors.fin.0', 'La durée minimale de location est de 4 heures.');

    $this->getJson("/api/vehicules?debut={$d->format('Y-m-d\TH:i')}")
        ->assertUnprocessable()->assertJsonValidationErrors('fin');
});

it('n\'expose aucune donnée client dans le calendrier de disponibilité', function () {
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();
    creerReservation($tesla, now()->addDays(4)->setTime(9, 0), now()->addDays(6)->setTime(9, 0));

    $json = $this->getJson('/api/vehicules/tesla-model-3/disponibilite')->assertOk()->getContent();

    expect($json)->not->toContain('@')->not->toContain('LCV-')->not->toContain('client');
});

it('affiche une fiche complète par slug ou par identifiant', function () {
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();

    $this->getJson('/api/vehicules/tesla-model-3')->assertOk()
        ->assertJsonPath('data.nom', 'Tesla Model 3')
        ->assertJsonStructure(['data' => ['description', 'photos', 'equipements', 'agence' => ['nom', 'horaires'], 'avis', 'age_minimum'], 'similaires']);

    $this->getJson("/api/vehicules/{$tesla->id}")->assertOk()->assertJsonPath('data.slug', 'tesla-model-3');
    $this->getJson('/api/vehicules/inconnu')->assertNotFound();
});

it('cache un véhicule désactivé', function () {
    Vehicule::where('slug', 'fiat-500')->update(['actif' => false]);

    $this->getJson('/api/vehicules/fiat-500')->assertNotFound();
    expect(collect($this->getJson('/api/vehicules?par_page=48')->json('data'))->pluck('slug'))->not->toContain('fiat-500');
});

it('fournit les valeurs des filtres', function () {
    $this->getJson('/api/vehicules/filtres')->assertOk()
        ->assertJsonStructure(['categories' => [['nom', 'slug', 'nb']], 'marques', 'carburants', 'transmissions', 'places', 'prix' => ['min', 'max'], 'equipements']);
});

function creerReservation(Vehicule $v, $debut, $fin, string $statut = 'confirmee'): Reservation
{
    return Reservation::create([
        'mode' => 'reservation', 'vehicule_id' => $v->id, 'debut' => $debut, 'fin' => $fin,
        'client_prenom' => 'Test', 'client_nom' => 'Client', 'client_email' => 'test@example.test', 'client_telephone' => '0700000000',
        'nb_jours' => 2, 'prix_jour' => $v->prix_jour, 'sous_total_location' => $v->prix_jour * 2,
        'total' => $v->prix_jour * 2, 'caution' => $v->caution, 'statut' => $statut,
    ]);
}
