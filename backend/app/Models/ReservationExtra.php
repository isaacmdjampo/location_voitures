<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReservationExtra extends Model
{
    public $timestamps = false;

    protected $fillable = ['reservation_id', 'extra_id', 'nom', 'quantite', 'prix_unitaire', 'total'];

    protected function casts(): array
    {
        return ['quantite' => 'integer', 'prix_unitaire' => 'integer', 'total' => 'integer'];
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function extra(): BelongsTo
    {
        return $this->belongsTo(Extra::class);
    }
}
