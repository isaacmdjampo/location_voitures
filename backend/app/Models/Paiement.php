<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Paiement extends Model
{
    protected $fillable = ['reservation_id', 'reference', 'methode', 'fournisseur', 'montant', 'devise', 'statut', 'telephone', 'donnees', 'paye_le'];

    protected $hidden = ['donnees'];

    protected function casts(): array
    {
        return ['montant' => 'integer', 'donnees' => 'array', 'paye_le' => 'datetime'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }
}
