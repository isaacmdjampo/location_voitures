<?php

namespace App\Support;

use App\Models\Reservation;

/** Liens vers le site Vue (les e-mails et l'API pointent vers les mêmes pages). */
final class LiensReservation
{
    public static function site(string $chemin = ''): string
    {
        return rtrim(explode(',', (string) config('app.frontend_url'))[0], '/').$chemin;
    }

    /** Page de suivi, accessible sans compte grâce au jeton. */
    public static function suivi(Reservation $reservation): string
    {
        return self::site("/ma-reservation/{$reservation->reference}?t={$reservation->token_acces}");
    }

    public static function recu(Reservation $reservation): string
    {
        return self::site("/ma-reservation/{$reservation->reference}/recu?t={$reservation->token_acces}");
    }

    public static function vehicule(Reservation $reservation): string
    {
        return self::site('/vehicule/'.($reservation->vehicule?->slug ?? ''));
    }

    /** URL absolue d'une image (les clients e-mail ne connaissent pas l'adresse du site). */
    public static function absolue(?string $url): ?string
    {
        if (! $url || preg_match('#^https?://#', $url)) {
            return $url;
        }

        return rtrim((string) config('app.url'), '/').'/'.ltrim($url, '/');
    }
}
