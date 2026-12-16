<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;

/** Fiche véhicule complète. */
class VehiculeDetailResource extends VehiculeResource
{
    public function toArray(Request $request): array
    {
        return array_merge(parent::toArray($request), [
            'description' => $this->description,
            'couleur' => $this->couleur,
            'consommation' => $this->consommation,
            'kilometrage' => $this->kilometrage,
            'age_minimum' => $this->age_minimum,
            'permis_annees_min' => $this->permis_annees_min,
            'statut' => ['code' => $this->statut->value, 'libelle' => $this->statut->libelle()],
            'photos' => $this->whenLoaded('photos', fn () => $this->photos->map(fn ($p) => [
                'url' => $p->url,
                'alt' => $p->alt ?: $this->nom,
            ])),
            'equipements' => $this->whenLoaded('equipements', fn () => $this->equipements->map(fn ($e) => [
                'nom' => $e->nom,
                'slug' => $e->slug,
                'icone' => $e->icone,
            ])),
            'agence' => $this->whenLoaded('agence', fn () => $this->agence ? new AgenceResource($this->agence) : null),
            'avis' => $this->whenLoaded('avis', fn () => AvisResource::collection($this->avis)),
        ]);
    }
}
