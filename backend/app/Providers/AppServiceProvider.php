<?php

namespace App\Providers;

use App\Mail\MessageLocavia;
use App\Paiements\Passerelle;
use App\Paiements\PasserelleSimulation;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Le fournisseur de paiement se choisit dans la configuration (services.paiement.fournisseur).
        $this->app->bind(Passerelle::class, fn () => match (config('services.paiement.fournisseur')) {
            default => new PasserelleSimulation,
        });
    }

    public function boot(): void
    {
        $this->limites();

        $frontend = rtrim(explode(',', (string) config('app.frontend_url'))[0], '/');

        // Les liens des e-mails ouvrent le site Vue, qui appelle ensuite l'API.
        $lienReinitialisation = fn ($user, string $token) => $frontend.'/mot-de-passe/nouveau?'.http_build_query([
            'token' => $token,
            'email' => $user->getEmailForPasswordReset(),
        ]);
        ResetPassword::createUrlUsing($lienReinitialisation);

        // Attention : ici Laravel transmet le jeton, pas l'URL.
        ResetPassword::toMailUsing(fn ($notifiable, string $token) => MessageLocavia::notification('Réinitialisez votre mot de passe Locavia', [
            'preheader' => 'Choisissez un nouveau mot de passe (lien valable 60 minutes).',
            'eyebrow' => 'Mot de passe',
            'titre' => 'Nouveau mot de passe',
            'intro' => ["Bonjour {$notifiable->prenom},", 'Vous avez demandé à changer votre mot de passe. Cliquez sur le bouton ci-dessous pour en choisir un nouveau.'],
            'bouton' => ['libelle' => 'Choisir un nouveau mot de passe', 'url' => $lienReinitialisation($notifiable, $token)],
            'note' => 'Ce lien est valable 60 minutes. Si vous n\'êtes pas à l\'origine de cette demande, ignorez simplement cet e-mail : votre mot de passe actuel reste valable.',
        ]));

        // URL signée relative : elle reste valide quel que soit le domaine par lequel l'API est appelée.
        VerifyEmail::createUrlUsing(function ($notifiable) use ($frontend) {
            $lien = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), [
                'id' => $notifiable->getKey(),
                'hash' => sha1($notifiable->getEmailForVerification()),
            ], absolute: false);

            return $frontend.'/email/confirmer?'.http_build_query(['lien' => $lien]);
        });

        VerifyEmail::toMailUsing(fn ($notifiable, string $url) => MessageLocavia::notification('Confirmez votre adresse e-mail', [
            'preheader' => 'Un clic pour activer votre compte Locavia.',
            'eyebrow' => 'Bienvenue',
            'titre' => "Bienvenue {$notifiable->prenom} !",
            'intro' => ['Merci d\'avoir créé votre compte Locavia. Confirmez votre adresse pour retrouver toutes vos réservations dans votre espace, y compris celles faites sans compte.'],
            'bouton' => ['libelle' => 'Confirmer mon adresse', 'url' => $url],
            'note' => 'Ce lien est valable 60 minutes. Vous n\'avez pas créé de compte ? Ignorez cet e-mail.',
        ]));
    }

    /**
     * Limites d'appels par adresse IP. Chaque limite nommée a son propre compteur :
     * les devis recalculés pendant la saisie ne consomment pas le quota des réservations ou des connexions.
     */
    private function limites(): void
    {
        $ip = fn (Request $request) => $request->ip();

        RateLimiter::for('public', fn (Request $r) => Limit::perMinute(120)->by($ip($r)));
        RateLimiter::for('devis', fn (Request $r) => Limit::perMinute(90)->by($ip($r)));
        RateLimiter::for('reservations', fn (Request $r) => Limit::perMinute(10)->by($ip($r)));
        RateLimiter::for('paiements', fn (Request $r) => Limit::perMinute(15)->by($ip($r)));
        RateLimiter::for('suivi', fn (Request $r) => Limit::perMinute(30)->by($ip($r)));
        RateLimiter::for('comptes', fn (Request $r) => Limit::perMinute(10)->by($ip($r)));
        // Retrouver ses réservations : par IP et par adresse, pour qu'on ne puisse pas inonder une boîte mail.
        RateLimiter::for('retrouver', fn (Request $r) => [
            Limit::perMinutes(10, 5)->by('ip:'.$ip($r)),
            Limit::perHour(3)->by('email:'.mb_strtolower((string) $r->input('email'))),
        ]);
        RateLimiter::for('renvoi-email', fn (Request $r) => Limit::perMinutes(10, 3)->by($r->user()?->id ?: $ip($r)));
    }
}
