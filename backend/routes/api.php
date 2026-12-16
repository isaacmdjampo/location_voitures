<?php

use App\Http\Controllers\Api\Admin\ReservationController as AdminReservation;
use App\Http\Controllers\Api\Admin\TableauDeBordController as AdminTableauDeBord;
use App\Http\Controllers\Api\AgenceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CompteController;
use App\Http\Controllers\Api\PaiementController;
use App\Http\Controllers\Api\ReferentielController;
use App\Http\Controllers\Api\ReservationController;
use App\Http\Controllers\Api\VehiculeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Vérification rapide que l'API répond (utilisée par le frontend et les tests).
Route::get('/statut', fn () => response()->json([
    'application' => config('app.name'),
    'statut' => 'ok',
    'heure' => now()->toIso8601String(),
]));

// --- API publique (lecture seule) ---
// Chaque groupe a son propre compteur (limites définies dans AppServiceProvider::limites).
Route::middleware('throttle:public')->group(function () {
    Route::get('/config', [ReferentielController::class, 'config']);

    Route::get('/vehicules', [VehiculeController::class, 'index']);
    Route::get('/vehicules/filtres', [VehiculeController::class, 'filtres']);
    Route::get('/vehicules/{vehicule}', [VehiculeController::class, 'show']);
    Route::get('/vehicules/{vehicule}/disponibilite', [VehiculeController::class, 'disponibilite']);

    Route::get('/agences', [AgenceController::class, 'index']);
    Route::get('/agences/{agence:slug}', [AgenceController::class, 'show']);

    Route::get('/extras', [ReferentielController::class, 'extras']);
    Route::get('/assurances', [ReferentielController::class, 'assurances']);
    Route::get('/remises', [ReferentielController::class, 'remises']);
    Route::get('/avis', [ReferentielController::class, 'avis']);
});

// --- Devis et réservations (avec ou sans compte) ---
Route::post('/devis', [ReservationController::class, 'devis'])->middleware('throttle:devis');
Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:reservations');
// Avant la route {reference} : « retrouver » n'est pas une référence.
Route::post('/reservations/retrouver', [ReservationController::class, 'retrouver'])->middleware('throttle:retrouver');
Route::get('/reservations/{reference}', [ReservationController::class, 'show'])->middleware('throttle:suivi');

// --- Paiement (simulé tant que le vrai prestataire n'est pas branché) ---
Route::post('/reservations/{reference}/annuler', [ReservationController::class, 'annuler'])->middleware('throttle:paiements');

Route::middleware('throttle:paiements')->group(function () {
    Route::post('/reservations/{reference}/paiements', [PaiementController::class, 'initier']);
    Route::post('/paiements/{reference}/confirmer', [PaiementController::class, 'confirmer']);
});

// --- Comptes (session par cookie, voir AuthController) ---
Route::prefix('auth')->group(function () {
    Route::get('/moi', [AuthController::class, 'moi']);

    Route::middleware('throttle:comptes')->group(function () {
        Route::post('/inscription', [AuthController::class, 'inscription']);
        Route::post('/connexion', [AuthController::class, 'connexion']);
        Route::post('/mot-de-passe/oublie', [AuthController::class, 'motDePasseOublie']);
        Route::post('/mot-de-passe/reinitialiser', [AuthController::class, 'reinitialiserMotDePasse']);
        Route::get('/email/verifier/{id}/{hash}', [AuthController::class, 'verifierEmail'])
            ->middleware('signed:relative')->name('verification.verify');
    });

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/deconnexion', [AuthController::class, 'deconnexion']);
        Route::put('/profil', [AuthController::class, 'majProfil']);
        Route::put('/mot-de-passe', [AuthController::class, 'majMotDePasse']);
        Route::post('/email/renvoyer', [AuthController::class, 'renvoyerVerification'])->middleware('throttle:renvoi-email');
    });
});

// --- Espace client ---
Route::middleware(['auth:sanctum', 'throttle:public'])->prefix('compte')->group(function () {
    Route::get('/reservations', [CompteController::class, 'reservations']);
});

// --- Espace agence : réservé aux administrateurs (routes ajoutées aux Jours 10 à 12) ---
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/session', fn (Request $request) => response()->json([
        'admin' => $request->user()->only(['id', 'prenom', 'nom', 'email']),
    ]));

    Route::get('/tableau-de-bord', AdminTableauDeBord::class);

    Route::get('/reservations', [AdminReservation::class, 'index']);
    Route::get('/reservations/{reference}', [AdminReservation::class, 'show']);
    Route::post('/reservations/{reference}/demarrer', [AdminReservation::class, 'demarrer']);
    Route::post('/reservations/{reference}/terminer', [AdminReservation::class, 'terminer']);
    Route::post('/reservations/{reference}/encaisser', [AdminReservation::class, 'encaisser']);
    Route::post('/reservations/{reference}/annuler', [AdminReservation::class, 'annuler']);
    Route::put('/reservations/{reference}/notes', [AdminReservation::class, 'notes']);
});
