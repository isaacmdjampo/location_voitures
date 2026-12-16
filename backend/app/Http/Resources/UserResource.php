<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'prenom' => $this->prenom,
            'nom' => $this->nom,
            'nom_complet' => $this->nom_complet,
            'email' => $this->email,
            'email_verifie' => $this->hasVerifiedEmail(),
            'telephone' => $this->telephone,
            'role' => $this->role->value,
            'est_admin' => $this->estAdmin(),
            'date_naissance' => $this->date_naissance?->toDateString(),
            'permis_numero' => $this->permis_numero,
            'permis_obtenu_le' => $this->permis_obtenu_le?->toDateString(),
            'langue' => $this->langue,
            'devise' => $this->devise,
            'membre_depuis' => $this->created_at?->toDateString(),
        ];
    }
}
