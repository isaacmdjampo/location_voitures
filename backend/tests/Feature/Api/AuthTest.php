<?php

use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

// Les requêtes du site Vue sont « avec état » (cookie de session) : Sanctum le reconnaît au Referer.
beforeEach(function () {
    $this->withHeader('Referer', 'http://localhost:5173/');
    RateLimiter::clear('connexion:client@locavia.test|127.0.0.1');
});

function inscription(array $surcharge = []): array
{
    return array_merge([
        'prenom' => 'Koffi', 'nom' => 'Yao', 'email' => 'Koffi.Yao@Example.test', 'telephone' => '+225 07 12 34 56 78',
        'password' => 'Secret123', 'password_confirmation' => 'Secret123', 'accepte_cgu' => true,
    ], $surcharge);
}

it('renvoie user null pour un visiteur, sans erreur', function () {
    $this->getJson('/api/auth/moi')->assertOk()->assertJson(['user' => null]);
});

it('inscrit un client, le connecte et envoie la confirmation d\'e-mail', function () {
    Notification::fake();

    $this->postJson('/api/auth/inscription', inscription())
        ->assertCreated()
        ->assertJsonPath('user.email', 'koffi.yao@example.test') // adresse normalisée
        ->assertJsonPath('user.role', 'client')
        ->assertJsonPath('user.email_verifie', false);

    $this->getJson('/api/auth/moi')->assertJsonPath('user.prenom', 'Koffi');
    Notification::assertSentTo(User::where('email', 'koffi.yao@example.test')->first(), VerifyEmail::class);
});

it('ne laisse pas un formulaire d\'inscription créer un admin', function () {
    $this->postJson('/api/auth/inscription', inscription(['role' => 'admin']))->assertCreated();

    expect(User::where('email', 'koffi.yao@example.test')->first()->estAdmin())->toBeFalse();
});

it('valide l\'inscription en français', function () {
    $this->postJson('/api/auth/inscription', inscription([
        'email' => 'client@locavia.test', 'password' => 'court', 'password_confirmation' => 'autre', 'accepte_cgu' => false,
    ]))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'password', 'accepte_cgu'])
        ->assertJsonPath('errors.email.0', 'Un compte existe déjà avec cette adresse. Connectez-vous ou réinitialisez votre mot de passe.');
});

it('connecte puis déconnecte un client', function () {
    $this->postJson('/api/auth/connexion', ['email' => 'CLIENT@locavia.test', 'password' => 'Client@2026'])
        ->assertOk()->assertJsonPath('user.prenom', 'Aïcha');
    $this->getJson('/api/auth/moi')->assertJsonPath('user.email', 'client@locavia.test');

    $this->postJson('/api/auth/deconnexion')->assertOk();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/auth/moi')->assertJson(['user' => null]);
});

it('refuse un mauvais mot de passe sans dire si le compte existe', function () {
    $this->postJson('/api/auth/connexion', ['email' => 'client@locavia.test', 'password' => 'faux'])
        ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Ces identifiants ne correspondent à aucun compte.');
    $this->postJson('/api/auth/connexion', ['email' => 'inconnu@locavia.test', 'password' => 'faux'])
        ->assertUnprocessable()->assertJsonPath('errors.email.0', 'Ces identifiants ne correspondent à aucun compte.');
});

it('bloque après 5 essais ratés', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/auth/connexion', ['email' => 'client@locavia.test', 'password' => "faux{$i}"])->assertUnprocessable();
    }
    $this->postJson('/api/auth/connexion', ['email' => 'client@locavia.test', 'password' => 'Client@2026'])
        ->assertStatus(429)->assertJsonValidationErrors('email');
});

it('réserve l\'espace agence aux administrateurs', function () {
    $this->getJson('/api/admin/session')->assertUnauthorized();

    $client = User::where('email', 'client@locavia.test')->first();
    $this->actingAs($client)->getJson('/api/admin/session')->assertForbidden();

    $admin = User::where('email', 'admin@locavia.test')->first();
    $this->actingAs($admin)->getJson('/api/admin/session')->assertOk()->assertJsonPath('admin.email', 'admin@locavia.test');
});

it('refuse un client sur la connexion de l\'espace agence', function () {
    $this->postJson('/api/auth/connexion', ['email' => 'client@locavia.test', 'password' => 'Client@2026', 'espace' => 'admin'])
        ->assertForbidden();
    $this->app['auth']->forgetGuards();
    $this->getJson('/api/auth/moi')->assertJson(['user' => null]);

    $this->postJson('/api/auth/connexion', ['email' => 'admin@locavia.test', 'password' => 'Locavia@2026', 'espace' => 'admin'])
        ->assertOk()->assertJsonPath('user.est_admin', true);
});

it('met à jour le profil mais pas le rôle', function () {
    $client = User::where('email', 'client@locavia.test')->first();

    $this->actingAs($client)->putJson('/api/auth/profil', [
        'prenom' => 'Aïcha', 'nom' => 'Koné-Traoré', 'telephone' => '+225 05 55 55 55 55', 'role' => 'admin', 'devise' => 'EUR',
    ])->assertOk()->assertJsonPath('user.nom', 'Koné-Traoré')->assertJsonPath('user.devise', 'EUR');

    expect($client->fresh()->estAdmin())->toBeFalse();
    $this->putJson('/api/auth/profil', ['prenom' => 'A', 'nom' => 'B', 'telephone' => '0707070707', 'date_naissance' => now()->subYears(15)->toDateString()])
        ->assertUnprocessable()->assertJsonPath('errors.date_naissance.0', 'Vous devez avoir au moins 18 ans.');
});

it('change le mot de passe en vérifiant l\'actuel', function () {
    $client = User::where('email', 'client@locavia.test')->first();

    $this->actingAs($client)->putJson('/api/auth/mot-de-passe', ['mot_de_passe_actuel' => 'mauvais', 'password' => 'Nouveau123', 'password_confirmation' => 'Nouveau123'])
        ->assertUnprocessable()->assertJsonValidationErrors('mot_de_passe_actuel');
    $this->putJson('/api/auth/mot-de-passe', ['mot_de_passe_actuel' => 'Client@2026', 'password' => 'Nouveau123', 'password_confirmation' => 'Nouveau123'])
        ->assertOk();

    expect(password_verify('Nouveau123', $client->fresh()->password))->toBeTrue();
});

it('réinitialise un mot de passe oublié via le lien e-mail', function () {
    Notification::fake();
    $client = User::where('email', 'client@locavia.test')->first();

    // Même réponse pour une adresse inconnue
    $inconnu = $this->postJson('/api/auth/mot-de-passe/oublie', ['email' => 'personne@locavia.test'])->assertOk()->json('message');
    $connu = $this->postJson('/api/auth/mot-de-passe/oublie', ['email' => 'client@locavia.test'])->assertOk()->json('message');
    expect($inconnu)->toBe($connu);

    $token = null;
    Notification::assertSentTo($client, ResetPassword::class, function ($n) use (&$token, $client) {
        $token = $n->token;
        expect($n->toMail($client)->actionUrl)->toStartWith('http://localhost:5173/mot-de-passe/nouveau?token=');

        return true;
    });

    $this->postJson('/api/auth/mot-de-passe/reinitialiser', ['token' => 'faux', 'email' => 'client@locavia.test', 'password' => 'Reset1234', 'password_confirmation' => 'Reset1234'])
        ->assertUnprocessable();
    $this->postJson('/api/auth/mot-de-passe/reinitialiser', ['token' => $token, 'email' => 'client@locavia.test', 'password' => 'Reset1234', 'password_confirmation' => 'Reset1234'])
        ->assertOk();
    $this->postJson('/api/auth/connexion', ['email' => 'client@locavia.test', 'password' => 'Reset1234'])->assertOk();
});

it('confirme l\'e-mail puis rattache les réservations faites sans compte', function () {
    Notification::fake();
    $tesla = Vehicule::where('slug', 'tesla-model-3')->first();
    $invite = Reservation::create([
        'mode' => 'reservation', 'vehicule_id' => $tesla->id, 'debut' => now()->addDays(40), 'fin' => now()->addDays(42),
        'client_prenom' => 'Koffi', 'client_nom' => 'Yao', 'client_email' => 'koffi.yao@example.test', 'client_telephone' => '0707070707',
        'nb_jours' => 2, 'prix_jour' => 90000, 'sous_total_location' => 180000, 'total' => 180000, 'caution' => 500000,
    ]);

    $this->postJson('/api/auth/inscription', inscription())->assertCreated();
    $user = User::where('email', 'koffi.yao@example.test')->first();
    expect($invite->fresh()->user_id)->toBeNull(); // pas encore confirmé : rien n'est rattaché

    $lien = null;
    Notification::assertSentTo($user, VerifyEmail::class, function ($n) use (&$lien, $user) {
        parse_str(parse_url($n->toMail($user)->actionUrl, PHP_URL_QUERY), $q);
        $lien = $q['lien'];

        return true;
    });

    $this->getJson($lien.'x')->assertForbidden(); // signature altérée
    $this->getJson($lien)->assertOk()->assertJsonPath('message', 'Adresse e-mail confirmée. 1 réservation(s) faite(s) sans compte ont été ajoutées à votre espace.');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue()
        ->and($invite->fresh()->user_id)->toBe($user->id);
});
