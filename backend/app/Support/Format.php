<?php

namespace App\Support;

use App\Models\Parametre;
use Carbon\CarbonInterface;

/** Mise en forme française des montants et des dates (e-mails, reçus). */
final class Format
{
    private const ESPACE = "\u{202F}"; // espace fine insécable, comme sur le site

    public static function prix(int|float|null $montant): string
    {
        return number_format((float) $montant, 0, ',', self::ESPACE).self::ESPACE.'FCFA';
    }

    /** Équivalent indicatif en euros (parité fixe). */
    public static function euros(int|float|null $montant): string
    {
        $taux = (float) Parametre::valeur('taux_eur', 655.957) ?: 655.957;

        return number_format((float) $montant / $taux, 2, ',', self::ESPACE).self::ESPACE.'€';
    }

    /** « samedi 26 décembre 2026 à 10:00 » */
    public static function dateHeure(?CarbonInterface $date): string
    {
        return $date ? $date->copy()->timezone(config('app.timezone'))->locale('fr')->isoFormat('dddd D MMMM YYYY [à] HH:mm') : '';
    }

    /** « sam. 26 déc. · 10:00 » */
    public static function dateCourte(?CarbonInterface $date): string
    {
        return $date ? $date->copy()->timezone(config('app.timezone'))->locale('fr')->isoFormat('ddd D MMM · HH:mm') : '';
    }

    public static function heure(?CarbonInterface $date): string
    {
        return $date ? $date->copy()->timezone(config('app.timezone'))->format('H:i') : '';
    }
}
