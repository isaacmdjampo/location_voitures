<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DevisRequest;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\Vehicule;
use App\Services\ReservationService;
use App\Services\TarificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReservationController extends Controller
{
    /** Devis détaillé, recalculé à chaque changement d'option (aucune écriture en base). */
    public function devis(DevisRequest $request, TarificationService $tarification): JsonResponse
    {
        $vehicule = $this->vehicule($request->input('vehicule'));

        return response()->json([
            'data' => $tarification->devis($vehicule, Carbon::parse($request->debut), Carbon::parse($request->fin), $request->validated()),
        ]);
    }

    /** Réserver (date future) ou louer (départ aujourd'hui), avec ou sans compte. */
    public function store(ReservationRequest $request, ReservationService $service): JsonResponse
    {
        $vehicule = $this->vehicule($request->input('vehicule'));
        $user = $request->user('sanctum');
        $reservation = $service->creer($vehicule, $request->validated(), $user);

        return response()->json([
            'message' => "Réservation {$reservation->reference} enregistrée. Finalisez le paiement pour la confirmer.",
            'data' => new ReservationResource($this->charger($reservation)),
            // Le lien de suivi permet de retrouver la réservation sans compte : il n'est donné qu'ici (et par e-mail).
            'acces' => [
                'token' => $reservation->token_acces,
                'lien' => rtrim(config('app.frontend_url'), '/')."/ma-reservation/{$reservation->reference}?t={$reservation->token_acces}",
            ],
        ], 201);
    }

    /** Suivi d'une réservation : par son titulaire connecté, un admin, ou avec le jeton du lien. */
    public function show(Request $request, string $reference): ReservationResource
    {
        $reservation = Reservation::where('reference', mb_strtoupper($reference))->first();
        $token = (string) ($request->header('X-Reservation-Token') ?: $request->query('t', ''));
        $user = $request->user('sanctum');

        $autorise = $reservation && (
            ($token !== '' && hash_equals($reservation->token_acces, $token))
            || ($user && ($user->id === $reservation->user_id || $user->estAdmin()))
        );
        // Même réponse si la réservation n'existe pas ou si l'accès est refusé : rien ne fuit.
        abort_unless($autorise, 404, 'Réservation introuvable. Vérifiez la référence et le lien reçu par e-mail.');

        return new ReservationResource($this->charger($reservation));
    }

    private function vehicule(mixed $valeur): Vehicule
    {
        $vehicule = is_scalar($valeur)
            ? Vehicule::where(ctype_digit((string) $valeur) ? 'id' : 'slug', (string) $valeur)->first()
            : null;
        abort_unless($vehicule, 404, 'Véhicule introuvable.');

        return $vehicule;
    }

    private function charger(Reservation $reservation): Reservation
    {
        return $reservation->load(['vehicule.photoPrincipale', 'vehicule.categorie', 'agenceDepart', 'agenceRetour', 'assurance', 'extras']);
    }
}
