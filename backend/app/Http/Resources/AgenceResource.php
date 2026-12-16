<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AgenceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nom' => $this->nom,
            'slug' => $this->slug,
            'type' => $this->type,
            'adresse' => $this->adresse,
            'commune' => $this->commune,
            'ville' => $this->ville,
            'latitude' => $this->latitude,
            'longitude' => $this->longitude,
            'telephone' => $this->telephone,
            'whatsapp' => $this->whatsapp,
            'email' => $this->email,
            'horaires' => $this->horaires,
            'ouverte_24h' => $this->ouverte_24h,
            'livraison_possible' => $this->livraison_possible,
            'frais_retour_autre_agence' => $this->frais_retour_autre_agence,
            'nb_vehicules' => $this->when(isset($this->vehicules_count), fn () => (int) $this->vehicules_count),
        ];
    }
}
