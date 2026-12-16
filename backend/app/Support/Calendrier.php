<?php

namespace App\Support;

use App\Models\Reservation;

/** Fichier .ics joint à la confirmation : la location s'ajoute à l'agenda du client en un clic. */
final class Calendrier
{
    public static function ics(Reservation $reservation): string
    {
        $r = $reservation->loadMissing(['vehicule', 'agenceDepart']);
        $utc = fn ($date) => $date->copy()->utc()->format('Ymd\THis\Z');
        $lieu = $r->livraison
            ? (string) $r->adresse_livraison
            : trim(($r->agenceDepart?->nom ?? 'Locavia').', '.($r->agenceDepart?->adresse ?? '').', Abidjan', ', ');

        $lignes = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Locavia//Reservations//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            "UID:{$r->reference}@locavia",
            'DTSTAMP:'.$utc(now()),
            'DTSTART:'.$utc($r->debut),
            'DTEND:'.$utc($r->fin),
            'SUMMARY:'.self::texte("Location Locavia : {$r->vehicule?->nom} ({$r->reference})"),
            'LOCATION:'.self::texte($lieu),
            'DESCRIPTION:'.self::texte("Réservation {$r->reference}. Pensez à votre pièce d'identité et à votre permis. Suivi : ".LiensReservation::suivi($r)),
            'BEGIN:VALARM',
            'ACTION:DISPLAY',
            'DESCRIPTION:'.self::texte('Prise en charge de votre voiture Locavia'),
            'TRIGGER:-PT2H',
            'END:VALARM',
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        return implode("\r\n", array_map(self::plier(...), $lignes))."\r\n";
    }

    private static function texte(string $valeur): string
    {
        return str_replace(['\\', ';', ',', "\n"], ['\\\\', '\;', '\,', '\n'], $valeur);
    }

    /** Lignes de 75 octets maximum (RFC 5545), sans couper un caractère accentué. */
    private static function plier(string $ligne): string
    {
        $morceaux = [];
        while (strlen($ligne) > 75) {
            $coupe = mb_strcut($ligne, 0, 75, 'UTF-8');
            $morceaux[] = $coupe;
            $ligne = ' '.substr($ligne, strlen($coupe));
        }
        $morceaux[] = $ligne;

        return implode("\r\n", $morceaux);
    }
}
