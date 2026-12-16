<?php

namespace App\Http\Controllers\Api;

use App\Enums\MethodePaiement;
use App\Http\Controllers\Controller;
use App\Http\Resources\ReservationResource;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Paiements\PasserelleSimulation;
use App\Services\PaiementService;
use App\Support\AccesReservation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PaiementController extends Controller
{
    /** 1. Le client choisit son moyen de paiement ; la demande part chez l'opérateur. */
    public function initier(Request $request, string $reference, PaiementService $service): JsonResponse
    {
        $reservation = AccesReservation::exiger($request, Reservation::where('reference', mb_strtoupper($reference))->first());

        $donnees = $request->validate([
            'methode' => ['required', Rule::enum(MethodePaiement::class)],
            'telephone' => ['nullable', 'string', 'max:30'],
        ], [
            'methode.required' => 'Choisissez un moyen de paiement.',
            'methode.enum' => "Ce moyen de paiement n'est pas proposé.",
        ]);
        $methode = MethodePaiement::from($donnees['methode']);

        [$paiement, $etape] = $service->initier($reservation, $methode, $donnees['telephone'] ?? null);

        return response()->json([
            'message' => $etape['message'],
            'paiement' => [
                'reference' => $paiement->reference,
                'methode' => $methode->value,
                'methode_libelle' => $methode->libelle(),
                'montant' => $paiement->montant,
                'devise' => $paiement->devise,
                'telephone' => self::masquer($paiement->telephone),
                'etape' => $etape['etape'],
                'demo' => $service->passerelle() instanceof PasserelleSimulation ? PasserelleSimulation::aide($methode) : null,
            ],
        ], 201);
    }

    /** 2. Le client valide (code, téléphone ou carte). */
    public function confirmer(Request $request, string $reference, PaiementService $service): JsonResponse
    {
        $paiement = Paiement::where('reference', mb_strtoupper($reference))->first();
        AccesReservation::exiger($request, $paiement?->reservation);

        $saisie = $request->validate([
            'code' => ['nullable', 'string', 'max:10'],
            'numero' => ['nullable', 'string', 'max:30'],
            'expiration' => ['nullable', 'string', 'max:7'],
            'cvc' => ['nullable', 'string', 'max:4'],
            'titulaire' => ['nullable', 'string', 'max:100'],
        ]);

        $reservation = $service->confirmer($paiement, $saisie);

        return response()->json([
            'message' => 'Paiement reçu. Votre réservation est confirmée !',
            'data' => new ReservationResource(ReservationController::charger($reservation->refresh())),
        ]);
    }

    /** « 0712345645 » → « 07 •• •• •• 45 ». */
    public static function masquer(?string $telephone): ?string
    {
        return $telephone ? substr($telephone, 0, 2).' •• •• •• '.substr($telephone, -2) : null;
    }
}
