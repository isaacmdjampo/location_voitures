<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\DevisRequest;
use App\Http\Requests\ReservationRequest;
use App\Http\Resources\ReservationResource;
use App\Models\Reservation;
use App\Models\Vehicule;
use App\Services\AnnulationService;
use App\Services\EmailsReservation;
use App\Services\ReservationService;
use App\Services\TarificationService;
use App\Support\AccesReservation;
use App\Support\Format;
use App\Support\LiensReservation;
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
            'message' => "Réservation {$reservation->reference} enregistrée. Finalisez le paiement pour la confirmer. Le lien de suivi vous a été envoyé par e-mail.",
            'data' => new ReservationResource(self::charger($reservation)),
            // Le lien de suivi permet de retrouver la réservation sans compte : il n'est donné qu'ici (et par e-mail).
            'acces' => [
                'token' => $reservation->token_acces,
                'lien' => LiensReservation::suivi($reservation),
            ],
        ], 201);
    }

    /** Suivi d'une réservation : par son titulaire connecté, un admin, ou avec le jeton du lien. */
    public function show(Request $request, string $reference): ReservationResource
    {
        $reservation = AccesReservation::exiger($request, Reservation::where('reference', mb_strtoupper($reference))->first());

        return new ReservationResource(self::charger($reservation));
    }

    /** Annulation par le client : titulaire connecté, ou toute personne ayant le lien de suivi. */
    public function annuler(Request $request, string $reference, AnnulationService $annulation): JsonResponse
    {
        $reservation = AccesReservation::exiger($request, Reservation::where('reference', mb_strtoupper($reference))->first());
        $motif = $request->validate(['motif' => ['nullable', 'string', 'max:180']])['motif'] ?? null;
        $conditions = $annulation->conditions($reservation);
        $reservation = $annulation->annuler($reservation, $motif);

        return response()->json([
            'message' => match (true) {
                $conditions['remboursement'] > 0 => 'Réservation annulée. Remboursement de '.Format::prix($conditions['remboursement']).' en cours.',
                default => 'Réservation annulée.',
            },
            'data' => new ReservationResource(self::charger($reservation->fresh())),
        ]);
    }

    /** « J'ai perdu mon lien » : la réponse est la même que l'adresse soit connue ou non. */
    public function retrouver(Request $request, EmailsReservation $emails): JsonResponse
    {
        $donnees = $request->validate(
            ['email' => ['required', 'string', 'email', 'max:255']],
            ['email.required' => 'Indiquez l\'adresse e-mail utilisée pour réserver.', 'email.email' => 'Cette adresse e-mail ne semble pas valide.'],
        );
        $emails->retrouver(mb_strtolower(trim($donnees['email'])));

        return response()->json([
            'message' => 'Si des réservations ont été faites avec cette adresse, vous allez recevoir un e-mail avec leurs liens dans quelques instants. Pensez à vérifier vos courriers indésirables.',
        ], 202);
    }

    private function vehicule(mixed $valeur): Vehicule
    {
        $vehicule = is_scalar($valeur)
            ? Vehicule::where(ctype_digit((string) $valeur) ? 'id' : 'slug', (string) $valeur)->first()
            : null;
        abort_unless($vehicule, 404, 'Véhicule introuvable.');

        return $vehicule;
    }

    public static function charger(Reservation $reservation): Reservation
    {
        return $reservation->load(['vehicule.photoPrincipale', 'vehicule.categorie', 'agenceDepart', 'agenceRetour', 'assurance', 'extras', 'paiements']);
    }
}
