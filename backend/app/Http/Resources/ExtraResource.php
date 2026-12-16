<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ExtraResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'description' => $this->description,
            'icone' => $this->icone,
            'type_tarif' => $this->type_tarif,
            'prix' => $this->prix,
            'plafond' => $this->plafond,
            'quantite_max' => $this->quantite_max,
        ];
    }
}
