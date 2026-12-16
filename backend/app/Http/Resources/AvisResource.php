<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Avis publié : prénom + initiale uniquement, jamais l'e-mail du client. */
class AvisResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'auteur' => $this->auteur,
            'note' => $this->note,
            'commentaire' => $this->commentaire,
            'reponse_agence' => $this->reponse_agence,
            'vehicule' => $this->whenLoaded('vehicule', fn () => $this->vehicule?->nom),
            'date' => $this->created_at?->toDateString(),
        ];
    }
}
