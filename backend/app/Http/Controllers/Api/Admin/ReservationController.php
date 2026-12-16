<?php

namespace App\Http\Controllers\Api\Admin;

use App\Enums\MethodePaiement;
use App\Enums\StatutReservation;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\ReservationAdminResource;
use App\Models\Reservation;
use App\Services\AnnulationService;
use App\Services\OperationsAgence;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

/** Gestion des réservations par l'agence. */
class ReservationController extends Controller
{
    private const RELATIONS = ['vehicule.photoPrincipale', 'vehicule.categorie', 'agenceDepart', 'agenceRetour', 'assurance', 'extras', 'paiements', 'user', 'codePromo'];

    /** Filtres rapides affichés en haut de la liste. */
    private const VUES = ['toutes', 'a_payer', 'a_venir', 'departs_du_jour', 'en_cours', 'retours_du_jour', 'en_retard', 'terminees', 'annulees'];

    public function index(Request $request): JsonResponse
    {
        $filtres = $request->validate([
            'vue' => ['nullable', Rule::in(self::VUES)],
            'q' => ['nullable', 'string', 'max:80'],
            'agence' => ['nullable', 'integer'],
            'mode' => ['nullable', Rule::in(['reservation', 'location'])],
            'du' => ['nullable', 'date'],
            'au' => ['nullable', 'date'],
            'tri' => ['nullable', Rule::in(['debut', '-debut', 'cree', '-cree', 'total', '-total'])],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $vue = $filtres['vue'] ?? 'toutes';

        $base = function () use ($filtres) {
            $q = Reservation::query();
            if ($texte = trim((string) ($filtres['q'] ?? ''))) {
                $q->where(fn (Builder $q) => $q
                    ->where('reference', 'like', '%'.mb_strtoupper($texte).'%')
                    ->orWhere('client_email', 'like', "%{$texte}%")
                    // Téléphone : seulement si la recherche contient au moins 4 chiffres (sinon « %% » trouverait tout).
                    ->when(strlen(preg_replace('/\D+/', '', $texte)) >= 4, fn (Builder $q) => $q
                        ->orWhere('client_telephone', 'like', '%'.trim(preg_replace('/\D+/', '%', $texte), '%').'%'))
                    ->orWhereRaw("concat(client_prenom, ' ', client_nom) like ?", ["%{$texte}%"])
                    ->orWhereHas('vehicule', fn (Builder $v) => $v->where('immatriculation', 'like', "%{$texte}%")
                        ->orWhereRaw("concat(marque, ' ', modele) like ?", ["%{$texte}%"])));
            }
            if (! empty($filtres['agence'])) {
                $q->where('agence_depart_id', $filtres['agence']);
            }
            if (! empty($filtres['mode'])) {
                $q->where('mode', $filtres['mode']);
            }
            if (! empty($filtres['du'])) {
                $q->where('fin', '>=', Carbon::parse($filtres['du'])->startOfDay());
            }
            if (! empty($filtres['au'])) {
                $q->where('debut', '<=', Carbon::parse($filtres['au'])->endOfDay());
            }

            return $q;
        };

        [$colonne, $sens] = $this->tri($filtres['tri'] ?? null, $vue);
        $page = self::vue($base(), $vue)->with(self::RELATIONS)->orderBy($colonne, $sens)->orderByDesc('id')->paginate(20);

        return response()->json([
            'data' => ReservationAdminResource::collection($page->getCollection()),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
            'compteurs' => collect(self::VUES)->mapWithKeys(fn ($v) => [$v => self::vue($base(), $v)->count()]),
        ]);
    }

    public function show(string $reference): ReservationAdminResource
    {
        return new ReservationAdminResource($this->trouver($reference)->load(self::RELATIONS));
    }

    public function demarrer(Request $request, string $reference, OperationsAgence $operations): JsonResponse
    {
        $reservation = $operations->demarrer($this->trouver($reference), $this->etatDesLieux($request));

        return $this->reponse($reservation, 'Location démarrée : bonne route au client !');
    }

    public function terminer(Request $request, string $reference, OperationsAgence $operations): JsonResponse
    {
        $reservation = $operations->terminer($this->trouver($reference), $this->etatDesLieux($request));

        return $this->reponse($reservation, 'Véhicule restitué, location terminée.');
    }

    public function encaisser(Request $request, string $reference, OperationsAgence $operations): JsonResponse
    {
        $donnees = $request->validate([
            'methode' => ['required', Rule::in(array_keys(MethodePaiement::AU_COMPTOIR))],
            'note' => ['nullable', 'string', 'max:180'],
        ], ['methode.required' => 'Choisissez le moyen de paiement.', 'methode.in' => 'Choisissez le moyen de paiement.']);
        $reservation = $operations->encaisser($this->trouver($reference), $donnees['methode'], $donnees['note'] ?? null);

        return $this->reponse($reservation, 'Paiement enregistré : la réservation est confirmée.');
    }

    public function annuler(Request $request, string $reference, AnnulationService $annulation): JsonResponse
    {
        $donnees = $request->validate([
            'motif' => ['required', 'string', 'min:3', 'max:180'],
            'rembourser' => ['required', 'boolean'],
        ], ['motif.required' => 'Indiquez le motif : il est envoyé au client.', 'motif.min' => 'Indiquez le motif : il est envoyé au client.']);
        $reservation = $annulation->annuler($this->trouver($reference), $donnees['motif'], (bool) $donnees['rembourser']);

        return $this->reponse($reservation, 'Réservation annulée. Le client a été prévenu par e-mail.');
    }

    public function notes(Request $request, string $reference): JsonResponse
    {
        $donnees = $request->validate(['notes_internes' => ['nullable', 'string', 'max:2000']]);
        $reservation = $this->trouver($reference);
        $reservation->update(['notes_internes' => $donnees['notes_internes'] ?? null]);

        return $this->reponse($reservation, 'Note enregistrée.');
    }

    /** Les vues rapides, aussi utilisées par le tableau de bord. */
    public static function vue(Builder $q, string $vue): Builder
    {
        $s = fn (StatutReservation ...$statuts) => array_map(fn ($x) => $x->value, $statuts);

        return match ($vue) {
            'a_payer' => $q->where('statut', StatutReservation::EnAttente->value)->where('statut_paiement', 'non_paye')
                ->where(fn ($q) => $q->whereNull('expire_le')->orWhere('expire_le', '>', now())),
            'a_venir' => $q->where('statut', StatutReservation::Confirmee->value)->where('debut', '>=', now()->startOfDay()),
            'departs_du_jour' => $q->whereIn('statut', $s(StatutReservation::Confirmee, StatutReservation::EnCours))
                ->whereBetween('debut', [now()->startOfDay(), now()->endOfDay()]),
            'en_cours' => $q->where('statut', StatutReservation::EnCours->value),
            'retours_du_jour' => $q->whereIn('statut', $s(StatutReservation::EnCours, StatutReservation::Terminee))
                ->whereBetween('fin', [now()->startOfDay(), now()->endOfDay()]),
            'en_retard' => $q->where(fn ($q) => $q
                ->where(fn ($q) => $q->where('statut', StatutReservation::EnCours->value)->where('fin', '<', now()))
                ->orWhere(fn ($q) => $q->where('statut', StatutReservation::Confirmee->value)->where('debut', '<', now()->subHour()))),
            'terminees' => $q->where('statut', StatutReservation::Terminee->value),
            'annulees' => $q->whereIn('statut', $s(StatutReservation::Annulee, StatutReservation::Refusee)),
            default => $q,
        };
    }

    private function tri(?string $tri, string $vue): array
    {
        $tri ??= in_array($vue, ['a_venir', 'departs_du_jour', 'a_payer'], true) ? 'debut' : (in_array($vue, ['en_cours', 'retours_du_jour', 'en_retard'], true) ? 'fin' : '-cree');
        $sens = str_starts_with($tri, '-') ? 'desc' : 'asc';
        $colonne = ['debut' => 'debut', 'fin' => 'fin', 'cree' => 'created_at', 'total' => 'total'][ltrim($tri, '-')];

        return [$colonne, $sens];
    }

    private function etatDesLieux(Request $request): array
    {
        return $request->validate([
            'km' => ['required', 'integer', 'min:0', 'max:2000000'],
            'carburant' => ['required', 'integer', 'between:0,4'],
            'remarques' => ['nullable', 'string', 'max:1000'],
        ], [
            'km.required' => 'Relevez le kilométrage au compteur.',
            'km.integer' => 'Le kilométrage est un nombre entier.',
            'carburant.required' => 'Indiquez le niveau de carburant.',
        ]);
    }

    private function trouver(string $reference): Reservation
    {
        $reservation = Reservation::where('reference', mb_strtoupper($reference))->first();
        abort_unless($reservation, 404, 'Réservation introuvable.');

        return $reservation;
    }

    private function reponse(Reservation $reservation, string $message): JsonResponse
    {
        return response()->json(['message' => $message, 'data' => new ReservationAdminResource($reservation->load(self::RELATIONS))]);
    }
}
