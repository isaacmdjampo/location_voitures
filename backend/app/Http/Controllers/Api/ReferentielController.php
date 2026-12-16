<?php

namespace App\Http\Controllers\Api;

use App\Enums\MethodePaiement;
use App\Http\Controllers\Controller;
use App\Http\Resources\AssuranceResource;
use App\Http\Resources\AvisResource;
use App\Http\Resources\ExtraResource;
use App\Models\Assurance;
use App\Models\Avis;
use App\Models\Extra;
use App\Models\Parametre;
use App\Models\RemiseDuree;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

/** Données publiques de référence : options, assurances, remises, réglages, avis. */
class ReferentielController extends Controller
{
    /** Réglages utiles au frontend (aucun secret ici). */
    public function config(): JsonResponse
    {
        $p = fn (string $cle, $defaut = null) => Parametre::valeur($cle, $defaut);

        return response()->json([
            'devise' => $p('devise_principale', 'XOF'),
            'taux_eur' => (float) $p('taux_eur', 655.957),
            'contact' => ['telephone' => $p('telephone'), 'whatsapp' => $p('whatsapp'), 'email' => $p('email_contact')],
            'annulation_gratuite_heures' => $p('annulation_gratuite_heures', 48),
            'frais_livraison' => $p('frais_livraison', 0),
            'frais_recuperation' => $p('frais_recuperation', 0),
            'location_delai_min_minutes' => $p('location_delai_min_minutes', 60),
            'livraison_delai_min_minutes' => $p('livraison_delai_min_minutes', 120),
            'paiement_delai_minutes' => $p('paiement_delai_minutes', 30),
            'tolerance_retour_minutes' => $p('tolerance_retour_minutes', 59),
            'reservation_jours_max' => $p('reservation_jours_max', 365),
            'horaires' => ['ouverture' => $p('heure_ouverture'), 'fermeture' => $p('heure_fermeture')],
            'age_minimum_conducteur' => $p('age_minimum_conducteur', 21),
            'paiement' => [
                'simulation' => config('services.paiement.fournisseur') === 'simulation',
                'moyens' => collect(MethodePaiement::cases())->map(fn (MethodePaiement $m) => [
                    'code' => $m->value, 'nom' => $m->libelle(), 'parcours' => $m->parcours(), 'prefixes' => $m->prefixes(),
                ])->values(),
            ],
        ]);
    }

    public function extras(): AnonymousResourceCollection
    {
        return ExtraResource::collection(Extra::where('actif', true)->orderBy('ordre')->get());
    }

    public function assurances(): AnonymousResourceCollection
    {
        return AssuranceResource::collection(Assurance::where('actif', true)->orderBy('ordre')->get());
    }

    public function remises(): JsonResponse
    {
        return response()->json(['data' => RemiseDuree::orderBy('jours_min')->get(['jours_min', 'pourcentage', 'libelle'])]);
    }

    /** Derniers avis publiés et note globale (accueil, page À propos). */
    public function avis(): AnonymousResourceCollection
    {
        $publies = Avis::publies();

        return AvisResource::collection(
            (clone $publies)->with('vehicule:id,marque,modele')->latest()->limit(12)->get()
        )->additional([
            'resume' => [
                'note_moyenne' => round((float) (clone $publies)->avg('note'), 1),
                'nb_avis' => (clone $publies)->count(),
            ],
        ]);
    }
}
