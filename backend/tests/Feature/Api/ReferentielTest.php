<?php

use App\Models\Avis;

it('liste les agences actives avec leur nombre de véhicules', function () {
    $this->getJson('/api/agences')->assertOk()
        ->assertJsonCount(5, 'data')
        ->assertJsonStructure(['data' => [['nom', 'type', 'adresse', 'latitude', 'longitude', 'horaires', 'ouverte_24h', 'nb_vehicules']]]);

    $this->getJson('/api/agences/aeroport-felix-houphouet-boigny')->assertOk()->assertJsonPath('data.ouverte_24h', true);
});

it('liste les options, les assurances et les remises', function () {
    $this->getJson('/api/extras')->assertOk()->assertJsonCount(6, 'data')->assertJsonPath('data.0.code', 'gps');
    $this->getJson('/api/assurances')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('data.2.franchise', 0);
    $this->getJson('/api/remises')->assertOk()->assertJsonCount(4, 'data');
});

it('publie uniquement les avis validés, avec la note moyenne', function () {
    Avis::create(['auteur' => 'Spam', 'note' => 1, 'statut' => 'en_attente', 'commentaire' => 'non modéré']);

    $this->getJson('/api/avis')->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('resume.nb_avis', 1)
        ->assertJsonMissing(['auteur' => 'Spam']);
});

it('expose la configuration publique sans secret', function () {
    $json = $this->getJson('/api/config')->assertOk()
        ->assertJsonPath('devise', 'XOF')
        ->assertJsonPath('annulation_gratuite_heures', 48)
        ->getContent();

    expect($json)->not->toContain('APP_KEY')->not->toContain('password');
});

it('autorise le frontend mais pas un site étranger (CORS)', function () {
    $this->getJson('/api/statut', ['Origin' => 'http://localhost:5173'])
        ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');

    $reponse = $this->getJson('/api/statut', ['Origin' => 'http://site-pirate.test']);
    expect($reponse->headers->get('Access-Control-Allow-Origin'))->not->toBe('http://site-pirate.test');
});

it('protège les routes réservées sans connexion', function () {
    $this->getJson('/api/admin/session')->assertUnauthorized();
    $this->putJson('/api/auth/profil', [])->assertUnauthorized();
});
