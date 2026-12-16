<?php

namespace App\Services;

use App\Enums\ModeReservation;
use App\Enums\StatutReservation;
use App\Models\Parametre;
use App\Models\Vehicule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Règles de disponibilité des véhicules.
 *
 * - Une période est [debut, fin[ ; deux périodes se chevauchent si a.debut < b.fin et a.fin > b.debut.
 * - Un temps de préparation (« battement ») est laissé entre deux locations.
 * - Départ aujourd'hui = Location ; départ un jour suivant = Réservation.
 */
class DisponibiliteService
{
    public function battementHeures(): int
    {
        return (int) Parametre::valeur('battement_heures', 2);
    }

    /** Période élargie du temps de préparation, utilisée pour chercher les conflits. */
    public function periodeAvecBattement(Carbon $debut, Carbon $fin): array
    {
        $h = $this->battementHeures();

        return [$debut->copy()->subHours($h), $fin->copy()->addHours($h)];
    }

    public function modePour(Carbon $debut): ModeReservation
    {
        return $debut->isSameDay(now()) ? ModeReservation::Location : ModeReservation::Reservation;
    }

    /**
     * Vérifie que la période demandée est acceptable (indépendamment du véhicule).
     * Retourne la liste des erreurs, en français, indexées par champ.
     */
    public function erreursPeriode(Carbon $debut, Carbon $fin): array
    {
        $erreurs = [];
        $delai = (int) Parametre::valeur('location_delai_min_minutes', 60);
        $joursMax = (int) Parametre::valeur('reservation_jours_max', 365);

        if ($debut->lt(now()->addMinutes($delai)->subMinute())) {
            $erreurs['debut'] = "Le départ doit être prévu au moins {$delai} minutes à l'avance.";
        } elseif ($debut->gt(now()->addDays($joursMax))) {
            $erreurs['debut'] = "Les réservations sont ouvertes jusqu'à {$joursMax} jours à l'avance.";
        }

        if ($fin->lte($debut)) {
            $erreurs['fin'] = 'Le retour doit être après le départ.';
        } elseif ($debut->diffInMinutes($fin) < 60 * 4) {
            $erreurs['fin'] = 'La durée minimale de location est de 4 heures.';
        } elseif ($debut->diffInDays($fin) > 90) {
            $erreurs['fin'] = 'Pour plus de 90 jours, contactez-nous pour une offre longue durée.';
        }

        return $erreurs;
    }

    public function estLibre(Vehicule $vehicule, Carbon $debut, Carbon $fin, ?int $saufReservationId = null): bool
    {
        [$d, $f] = $this->periodeAvecBattement($debut, $fin);

        return $vehicule->estLibreEntre($d, $f, $saufReservationId);
    }

    /**
     * Périodes occupées d'un véhicule (réservations actives et blocages) entre deux dates,
     * sans aucune donnée client : sert au calendrier public.
     */
    public function periodesOccupees(Vehicule $vehicule, Carbon $de, Carbon $a): Collection
    {
        $reservations = $vehicule->reservations()
            ->whereIn('statut', StatutReservation::bloquants())
            ->where('debut', '<', $a)->where('fin', '>', $de)
            ->get(['debut', 'fin'])
            ->map(fn ($r) => ['debut' => $r->debut, 'fin' => $r->fin, 'type' => 'reserve']);

        $blocages = $vehicule->blocages()
            ->where('debut', '<', $a)->where('fin', '>', $de)
            ->get(['debut', 'fin'])
            ->map(fn ($b) => ['debut' => $b->debut, 'fin' => $b->fin, 'type' => 'indisponible']);

        return $reservations->concat($blocages)->sortBy('debut')->values()
            ->map(fn ($p) => [
                'debut' => $p['debut']->toIso8601String(),
                'fin' => $p['fin']->toIso8601String(),
                'type' => $p['type'],
            ]);
    }
}
