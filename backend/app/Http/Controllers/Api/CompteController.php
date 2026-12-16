<?php

namespace App\Http\Controllers\Api;

use App\Enums\StatutReservation;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Espace client : les réservations rattachées au compte connecté. */
class CompteController extends Controller
{
    private const ONGLETS = ['a_venir', 'passees', 'annulees'];

    private const RELATIONS = ['vehicule.photoPrincipale', 'vehicule.categorie', 'agenceDepart', 'agenceRetour', 'assurance', 'paiements'];

    public function reservations(Request $request): JsonResponse
    {
        $onglet = in_array($request->query('onglet'), self::ONGLETS, true) ? $request->query('onglet') : 'a_venir';
        $base = fn () => Reservation::where('user_id', $request->user()->id);

        $page = $this->filtrer($base(), $onglet)
            ->with(self::RELATIONS)
            // À venir : la plus proche d'abord ; sinon la plus récente d'abord.
            ->orderBy('debut', $onglet === 'a_venir' ? 'asc' : 'desc')
            ->paginate(min(24, max(1, (int) $request->query('par_page', 8))));

        $prochaine = $this->filtrer($base(), 'a_venir')
            ->whereIn('statut', [StatutReservation::Confirmee->value, StatutReservation::EnCours->value])
            ->with(self::RELATIONS)->orderBy('debut')->first();

        return response()->json([
            'data' => ReservationResource::collection($page->getCollection()),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
            'onglet' => $onglet,
            'compteurs' => collect(self::ONGLETS)->mapWithKeys(fn ($o) => [$o => $this->filtrer($base(), $o)->count()]),
            'prochaine' => $prochaine ? new ReservationResource($prochaine) : null,
        ]);
    }

    /**
     *   à venir  : en attente de paiement (délai non dépassé), confirmée ou en cours, pas encore rendue ;
     *   passées  : terminées, ou dont la date de retour est passée ;
     *   annulées : annulées, refusées, ou non payées dans le délai.
     */
    private function filtrer(Builder $q, string $onglet): Builder
    {
        $actives = [StatutReservation::Confirmee->value, StatutReservation::EnCours->value];

        return match ($onglet) {
            'a_venir' => $q->where('fin', '>=', now())->where(fn ($q) => $q
                ->whereIn('statut', $actives)
                ->orWhere(fn ($q) => $q->where('statut', StatutReservation::EnAttente->value)
                    ->where(fn ($q) => $q->whereNull('expire_le')->orWhere('expire_le', '>', now())))),
            'passees' => $q->where(fn ($q) => $q
                ->where('statut', StatutReservation::Terminee->value)
                ->orWhere(fn ($q) => $q->whereIn('statut', $actives)->where('fin', '<', now()))),
            default => $q->where(fn ($q) => $q
                ->whereIn('statut', [StatutReservation::Annulee->value, StatutReservation::Refusee->value])
                ->orWhere(fn ($q) => $q->where('statut', StatutReservation::EnAttente->value)->where('expire_le', '<=', now()))),
        };
    }
}
