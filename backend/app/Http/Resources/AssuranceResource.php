<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AssuranceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'nom' => $this->nom,
            'description' => $this->description,
            'prix_jour' => $this->prix_jour,
            'franchise' => $this->franchise,
            'couvertures' => $this->couvertures ?? [],
            'recommandee' => $this->recommandee,
        ];
    }
}
