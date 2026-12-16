<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\StatutReservation;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ReservationAdminResource;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Vehicule;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/** Tableau de bord de l'agence : la journée, les chiffres du mois, la flotte. */
class TableauDeBordController extends Controller
{
    private const RELATIONS = ['vehicule.photoPrincipale', 'vehicule.categorie', 'agenceDepart', 'agenceRetour', 'paiements'];

    public function __invoke(): JsonResponse
    {
        $maintenant = now();
        $debutMois = $maintenant->copy()->startOfMonth();
        // Même nombre de jours au mois précédent, pour une comparaison juste en cours de mois.
        $debutMoisPrec = $debutMois->copy()->subMonthNoOverflow();
        $finMoisPrec = $debutMoisPrec->copy()->addSeconds($debutMois->diffInSeconds($maintenant));

        $journee = fn (string $vue) => ReservationController::vue(Reservation::query(), $vue)->with(self::RELATIONS);

        $vehiculesActifs = Vehicule::where('actif', true)->count();
        $loues = Reservation::where('statut', StatutReservation::EnCours->value)->distinct('vehicule_id')->count('vehicule_id');
        $maintenance = Vehicule::where('actif', true)->where('statut', '!=', 'disponible')->count();
        $reservesAujourdhui = Reservation::where('statut', StatutReservation::Confirmee->value)
            ->where('debut', '<=', $maintenant->copy()->endOfDay())->where('fin', '>=', $maintenant)->distinct('vehicule_id')->count('vehicule_id');

        $paiementsMois = $this->paiements($debutMois, $maintenant);
        $paiementsPrec = $this->paiements($debutMoisPrec, $finMoisPrec);
        $reservationsMois = Reservation::whereBetween('created_at', [$debutMois, $maintenant])->count();
        $reservationsPrec = Reservation::whereBetween('created_at', [$debutMoisPrec, $finMoisPrec])->count();
        $payeesMois = Reservation::whereBetween('confirmee_le', [$debutMois, $maintenant])->where('statut_paiement', 'paye');

        return response()->json([
            'maintenant' => $maintenant->toIso8601String(),
            'chiffres' => [
                'revenus_mois' => $this->net($paiementsMois),
                'revenus_mois_precedent' => $this->net($paiementsPrec),
                'reservations_mois' => $reservationsMois,
                'reservations_mois_precedent' => $reservationsPrec,
                'panier_moyen' => (int) round((clone $payeesMois)->avg('total') ?? 0),
                'a_encaisser' => [
                    'nombre' => ReservationController::vue(Reservation::query(), 'a_payer')->count(),
                    'montant' => (int) ReservationController::vue(Reservation::query(), 'a_payer')->sum('total'),
                ],
                'annulations_mois' => Reservation::whereBetween('annulee_le', [$debutMois, $maintenant])->count(),
            ],
            'aujourdhui' => [
                'departs' => ReservationAdminResource::collection($journee('departs_du_jour')->orderBy('debut')->get()),
                'retours' => ReservationAdminResource::collection($journee('retours_du_jour')->orderBy('fin')->get()),
                'retards' => ReservationAdminResource::collection($journee('en_retard')->orderBy('fin')->get()),
            ],
            'flotte' => [
                'total' => $vehiculesActifs,
                'loues' => $loues,
                'reserves' => $reservesAujourdhui,
                'maintenance' => $maintenance,
                'disponibles' => max(0, $vehiculesActifs - $loues - $reservesAujourdhui - $maintenance),
                'taux_occupation' => $vehiculesActifs ? (int) round($loues / $vehiculesActifs * 100) : 0,
            ],
            'serie' => $this->serie(30),
            'top_vehicules' => $this->topVehicules(),
            'dernieres' => ReservationAdminResource::collection(Reservation::with(self::RELATIONS)->latest()->limit(6)->get()),
        ]);
    }

    /** Paiements encaissés sur la période (y compris ceux remboursés depuis, déduits par net()). */
    private function paiements(Carbon $du, Carbon $au): Collection
    {
        return Paiement::whereIn('statut', ['reussi', 'rembourse'])->whereBetween('paye_le', [$du, $au])->get(['montant', 'statut', 'donnees']);
    }

    /** Chiffre d'affaires net : encaissé moins remboursé. */
    private function net(Collection $paiements): int
    {
        return (int) $paiements->sum(fn ($p) => $p->montant - ($p->statut === 'rembourse' ? $p->montant : (int) ($p->donnees['rembourse'] ?? 0)));
    }

    /** Revenus nets et nouvelles réservations, jour par jour. */
    private function serie(int $jours): array
    {
        $debut = now()->subDays($jours - 1)->startOfDay();
        $parJour = Paiement::whereIn('statut', ['reussi', 'rembourse'])->where('paye_le', '>=', $debut)->get(['montant', 'statut', 'donnees', 'paye_le'])
            ->groupBy(fn ($p) => $p->paye_le->toDateString());
        $reservations = Reservation::where('created_at', '>=', $debut)->get(['created_at'])->countBy(fn ($r) => $r->created_at->toDateString());

        return collect(range(0, $jours - 1))->map(function ($i) use ($debut, $parJour, $reservations) {
            $jour = $debut->copy()->addDays($i)->toDateString();

            return ['date' => $jour, 'revenus' => $this->net($parJour->get($jour, collect())), 'reservations' => $reservations->get($jour, 0)];
        })->all();
    }

    /** Les 5 véhicules qui ont le plus rapporté sur 90 jours. */
    private function topVehicules(): array
    {
        return Reservation::with('vehicule.photoPrincipale')
            ->whereIn('statut', [StatutReservation::Confirmee->value, StatutReservation::EnCours->value, StatutReservation::Terminee->value])
            ->where('debut', '>=', now()->subDays(90))
            ->get(['vehicule_id', 'total', 'nb_jours'])
            ->groupBy('vehicule_id')
            ->map(fn ($groupe) => [
                'nom' => $groupe->first()->vehicule?->nom,
                'photo' => $groupe->first()->vehicule?->photoPrincipale?->url,
                'revenus' => (int) $groupe->sum('total'),
                'jours' => (int) $groupe->sum('nb_jours'),
                'locations' => $groupe->count(),
            ])
            ->sortByDesc('revenus')->take(5)->values()->all();
    }
}
