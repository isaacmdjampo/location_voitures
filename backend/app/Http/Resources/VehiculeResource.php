<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Véhicule dans une liste (catalogue, accueil, similaires). */
class VehiculeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'nom' => $this->nom,
            'marque' => $this->marque,
            'modele' => $this->modele,
            'annee' => $this->annee,
            'categorie' => $this->whenLoaded('categorie', fn () => [
                'nom' => $this->categorie->nom,
                'slug' => $this->categorie->slug,
            ]),
            'carburant' => $this->carburant,
            'transmission' => $this->transmission,
            'places' => $this->places,
            'portes' => $this->portes,
            'coffre_litres' => $this->coffre_litres,
            'puissance_ch' => $this->puissance_ch,
            'autonomie_km' => $this->autonomie_km,
            'prix_jour' => $this->prix_jour,
            'caution' => $this->caution,
            'km_inclus_jour' => $this->km_inclus_jour,
            'chauffeur_disponible' => $this->chauffeur_disponible,
            'prix_chauffeur_jour' => $this->whenLoaded('categorie', fn () => $this->categorie->prix_chauffeur_jour),
            'photo' => $this->whenLoaded('photoPrincipale', fn () => $this->photoPrincipale?->url),
            'agence' => $this->whenLoaded('agence', fn () => $this->agence ? [
                'id' => $this->agence->id,
                'nom' => $this->agence->nom,
                'commune' => $this->agence->commune,
            ] : null),
            // Présents quand la requête a chargé les agrégats (null = aucun avis publié)
            'note_moyenne' => $this->when($this->aAttribut('nb_avis'), fn () => $this->note_moyenne === null ? null : round((float) $this->note_moyenne, 1)),
            'nb_avis' => $this->when($this->aAttribut('nb_avis'), fn () => (int) $this->nb_avis),
            'mise_en_avant' => $this->mise_en_avant,
            'disponible' => $this->statut->value === 'disponible',
            'equipements' => $this->whenLoaded('equipements', fn () => $this->equipements->pluck('nom')),
        ];
    }

    protected function aAttribut(string $cle): bool
    {
        return array_key_exists($cle, $this->resource->getAttributes());
    }
}
