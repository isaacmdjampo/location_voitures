<?php

use App\Http\Controllers\Api\AgenceController;
use App\Http\Controllers\Api\AuthController;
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

// --- API publique (lecture seule), limitée à 120 requêtes par minute et par adresse IP ---
Route::middleware('throttle:120,1')->group(function () {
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
Route::post('/devis', [ReservationController::class, 'devis'])->middleware('throttle:60,1');
Route::post('/reservations', [ReservationController::class, 'store'])->middleware('throttle:10,1');
Route::get('/reservations/{reference}', [ReservationController::class, 'show'])->middleware('throttle:30,1');

// --- Comptes (session par cookie, voir AuthController) ---
Route::prefix('auth')->group(function () {
    Route::get('/moi', [AuthController::class, 'moi']);

    Route::middleware('throttle:10,1')->group(function () {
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
        Route::post('/email/renvoyer', [AuthController::class, 'renvoyerVerification'])->middleware('throttle:3,10');
    });
});

// --- Espace agence : réservé aux administrateurs (routes ajoutées aux Jours 10 à 12) ---
Route::middleware(['auth:sanctum', 'admin'])->prefix('admin')->group(function () {
    Route::get('/session', fn (Request $request) => response()->json([
        'admin' => $request->user()->only(['id', 'prenom', 'nom', 'email']),
    ]));
});
