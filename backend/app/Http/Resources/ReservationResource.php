<?php

namespace App\Http\Resources;

use App\Enums\MethodePaiement;
use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Http\Controllers\Api\PaiementController;
use App\Models\Parametre;
use App\Services\AnnulationService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Réservation vue par le client (jamais le jeton d'accès ni les notes internes). */
class ReservationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $enAttente = $this->statut === StatutReservation::EnAttente && $this->statut_paiement === StatutPaiement::NonPaye;
        $limiteAnnulation = $this->debut->copy()->subHours((int) Parametre::valeur('annulation_gratuite_heures', 48));

        return [
            'reference' => $this->reference,
            'mode' => $this->mode->value,
            'mode_libelle' => $this->mode->libelle(),
            'statut' => $this->statut->value,
            'statut_libelle' => $this->statut->libelle(),
            'statut_paiement' => $this->statut_paiement->value,
            'payable' => $this->estPayable(),
            'a_payer_avant' => $enAttente ? $this->expire_le?->toIso8601String() : null,
            'annulation' => app(AnnulationService::class)->conditions($this->resource),
            'motif_annulation' => $this->motif_annulation,
            'annulee_le' => $this->annulee_le?->toIso8601String(),
            'annulation_gratuite_jusqu_au' => $limiteAnnulation->isFuture() ? $limiteAnnulation->toIso8601String() : null,
            'debut' => $this->debut->toIso8601String(),
            'fin' => $this->fin->toIso8601String(),
            'nb_jours' => $this->nb_jours,
            'vehicule' => $this->whenLoaded('vehicule', fn () => [
                'id' => $this->vehicule->id,
                'slug' => $this->vehicule->slug,
                'nom' => $this->vehicule->nom,
                'photo' => $this->vehicule->relationLoaded('photoPrincipale') ? $this->vehicule->photoPrincipale?->url : null,
                'categorie' => $this->vehicule->relationLoaded('categorie') ? $this->vehicule->categorie?->nom : null,
            ]),
            'agence_depart' => $this->whenLoaded('agenceDepart', fn () => $this->agenceDepart ? new AgenceResource($this->agenceDepart) : null),
            'agence_retour' => $this->whenLoaded('agenceRetour', fn () => $this->agenceRetour ? new AgenceResource($this->agenceRetour) : null),
            'livraison' => $this->livraison,
            'adresse_livraison' => $this->adresse_livraison,
            'recuperation' => $this->recuperation,
            'adresse_recuperation' => $this->adresse_recuperation,
            'avec_chauffeur' => $this->avec_chauffeur,
            'assurance' => $this->whenLoaded('assurance', fn () => $this->assurance ? [
                'code' => $this->assurance->code, 'nom' => $this->assurance->nom, 'franchise' => $this->assurance->franchise,
            ] : null),
            'extras' => $this->whenLoaded('extras', fn () => $this->extras->map(fn ($e) => [
                'nom' => $e->nom, 'quantite' => $e->quantite, 'prix_unitaire' => $e->prix_unitaire, 'total' => $e->total,
            ])),
            'conducteur' => [
                'prenom' => $this->client_prenom,
                'nom' => $this->client_nom,
                'email' => $this->client_email,
                'telephone' => $this->client_telephone,
            ],
            'montants' => [
                'prix_jour' => $this->prix_jour,
                'sous_total_location' => $this->sous_total_location,
                'remise_duree' => $this->remise_duree,
                'total_extras' => $this->total_extras,
                'total_assurance' => $this->total_assurance,
                'total_chauffeur' => $this->total_chauffeur,
                'frais_livraison' => $this->frais_livraison,
                'frais_retour' => $this->frais_retour,
                'remise_promo' => $this->remise_promo,
            ],
            'total' => $this->total,
            'caution' => $this->caution,
            'km_inclus' => $this->km_inclus,
            'devise' => $this->devise,
            // Paiements réussis (reçu) : jamais le numéro de carte ni le téléphone complet.
            'paiements' => $this->whenLoaded('paiements', fn () => $this->paiements
                ->whereIn('statut', ['reussi', 'rembourse'])->values()
                ->map(fn ($p) => [
                    'reference' => $p->reference,
                    'methode' => $p->methode,
                    'methode_libelle' => MethodePaiement::tryFrom($p->methode)?->libelle() ?? $p->methode,
                    'montant' => $p->montant,
                    'statut' => $p->statut,
                    'paye_le' => $p->paye_le?->toIso8601String(),
                    'telephone' => PaiementController::masquer($p->telephone),
                    'carte' => isset($p->donnees['fin']) ? trim(($p->donnees['marque'] ?? 'Carte').' •••• '.$p->donnees['fin']) : null,
                    'simulation' => $p->fournisseur === 'simulation',
                    'rembourse' => $p->donnees['rembourse'] ?? null,
                ])),
            'cree_le' => $this->created_at?->toIso8601String(),
        ];
    }
}
