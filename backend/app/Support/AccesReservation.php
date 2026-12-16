<?php

namespace App\Support;

use App\Models\Reservation;
use Illuminate\Http\Request;

/**
 * Qui peut voir ou payer une réservation : son titulaire connecté, un administrateur,
 * ou toute personne qui a le jeton du lien de suivi (réservation sans compte).
 */
final class AccesReservation
{
    public static function jeton(Request $request): string
    {
        return (string) ($request->header('X-Reservation-Token') ?: $request->query('t', ''));
    }

    public static function autorise(Request $request, ?Reservation $reservation): bool
    {
        if (! $reservation) {
            return false;
        }
        $jeton = self::jeton($request);
        if ($jeton !== '' && hash_equals($reservation->token_acces, $jeton)) {
            return true;
        }
        $user = $request->user('sanctum');

        return (bool) $user && ($user->id === $reservation->user_id || $user->estAdmin());
    }

    /** Même réponse si la réservation n'existe pas ou si l'accès est refusé : rien ne fuit. */
    public static function exiger(Request $request, ?Reservation $reservation): Reservation
    {
        abort_unless(self::autorise($request, $reservation), 404, 'Réservation introuvable. Vérifiez la référence et le lien reçu par e-mail.');

        return $reservation;
    }
}
