<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ConnexionRequest;
use App\Http\Requests\Auth\InscriptionRequest;
use App\Http\Requests\Auth\ProfilRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as RegleMotDePasse;
use Illuminate\Validation\ValidationException;

/**
 * Comptes clients et administrateurs.
 * Authentification par cookie de session (Sanctum SPA) : aucun jeton n'est stocké dans le navigateur.
 */
class AuthController extends Controller
{
    /** Utilisateur connecté, ou null (réponse 200 dans les deux cas : pas d'erreur dans la console). */
    public function moi(Request $request): JsonResponse
    {
        $user = $request->user('sanctum');

        return response()->json(['user' => $user ? new UserResource($user) : null]);
    }

    public function inscription(InscriptionRequest $request): JsonResponse
    {
        $user = User::create($request->safe()->only(['prenom', 'nom', 'email', 'telephone', 'password']));

        Auth::guard('web')->login($user);
        $request->session()->regenerate();
        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Bienvenue chez Locavia ! Un e-mail de confirmation vient de vous être envoyé.',
            'user' => new UserResource($user),
        ], 201);
    }

    public function connexion(ConnexionRequest $request): JsonResponse
    {
        // 5 essais par minute pour un même e-mail depuis une même adresse IP
        $cle = 'connexion:'.$request->validated('email').'|'.$request->ip();
        if (RateLimiter::tooManyAttempts($cle, 5)) {
            throw ValidationException::withMessages([
                'email' => __('auth.throttle', ['seconds' => RateLimiter::availableIn($cle)]),
            ])->status(429);
        }

        $identifiants = $request->only('email', 'password');
        if (! Auth::guard('web')->attempt($identifiants, $request->boolean('se_souvenir'))) {
            RateLimiter::hit($cle, 60);
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        RateLimiter::clear($cle);

        /** @var User $user */
        $user = Auth::guard('web')->user();
        if ($request->validated('espace') === 'admin' && ! $user->estAdmin()) {
            $this->fermerSession($request);
            throw ValidationException::withMessages(['email' => 'Ce compte n\'a pas accès à l\'espace agence.'])->status(403);
        }

        $request->session()->regenerate(); // protège contre la fixation de session
        $user->rattacherReservations();

        return response()->json(['message' => "Bonjour {$user->prenom} !", 'user' => new UserResource($user)]);
    }

    public function deconnexion(Request $request): JsonResponse
    {
        $this->fermerSession($request);

        return response()->json(['message' => 'Vous êtes déconnecté.']);
    }

    public function majProfil(ProfilRequest $request): JsonResponse
    {
        $user = $request->user();
        $user->update($request->validated());

        return response()->json(['message' => 'Profil mis à jour.', 'user' => new UserResource($user->fresh())]);
    }

    public function majMotDePasse(Request $request): JsonResponse
    {
        $request->validate([
            'mot_de_passe_actuel' => ['required', 'current_password:web'],
            'password' => ['required', 'confirmed', 'different:mot_de_passe_actuel', RegleMotDePasse::min(8)->letters()->numbers()],
        ], [
            'mot_de_passe_actuel.current_password' => 'Le mot de passe actuel est incorrect.',
            'password.different' => 'Choisissez un mot de passe différent de l\'actuel.',
        ], ['mot_de_passe_actuel' => 'le mot de passe actuel', 'password' => 'le nouveau mot de passe']);

        $request->user()->forceFill(['password' => $request->password, 'remember_token' => Str::random(60)])->save();
        // Les autres appareils connectés sont déconnectés
        Auth::guard('web')->logoutOtherDevices($request->password);

        return response()->json(['message' => 'Mot de passe modifié.']);
    }

    /** Réponse identique que l'adresse existe ou non : on ne révèle pas qui est client. */
    public function motDePasseOublie(Request $request): JsonResponse
    {
        $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => mb_strtolower(trim($request->email))]);

        return response()->json(['message' => __('passwords.user')]);
    }

    public function reinitialiserMotDePasse(Request $request): JsonResponse
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', RegleMotDePasse::min(8)->letters()->numbers()],
        ]);

        $statut = Password::reset(
            ['email' => mb_strtolower(trim($request->email))] + $request->only('password', 'password_confirmation', 'token'),
            function (User $user, string $motDePasse) {
                $user->forceFill(['password' => $motDePasse, 'remember_token' => Str::random(60)])->save();
                event(new PasswordReset($user));
            },
        );

        if ($statut !== Password::PasswordReset) {
            throw ValidationException::withMessages(['email' => __($statut)]);
        }

        return response()->json(['message' => __($statut)]);
    }

    /** Lien reçu par e-mail (URL signée, valable 60 min). */
    public function verifierEmail(Request $request, int $id, string $hash): JsonResponse
    {
        $user = User::findOrFail($id);
        abort_unless(hash_equals(sha1($user->getEmailForVerification()), $hash), 403, 'Lien de confirmation invalide.');

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }
        $nb = $user->rattacherReservations();

        return response()->json([
            'message' => 'Adresse e-mail confirmée.'.($nb ? " {$nb} réservation(s) faite(s) sans compte ont été ajoutées à votre espace." : ''),
        ]);
    }

    public function renvoyerVerification(Request $request): JsonResponse
    {
        if ($request->user()->hasVerifiedEmail()) {
            return response()->json(['message' => 'Votre adresse est déjà confirmée.']);
        }
        $request->user()->sendEmailVerificationNotification();

        return response()->json(['message' => 'Un nouveau lien de confirmation vient de vous être envoyé.']);
    }

    private function fermerSession(Request $request): void
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
    }
}
