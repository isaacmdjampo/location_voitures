<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Avis extends Model
{
    protected $table = 'avis';

    protected $fillable = ['reservation_id', 'user_id', 'vehicule_id', 'auteur', 'note', 'commentaire', 'statut', 'reponse_agence'];

    protected function casts(): array
    {
        return ['note' => 'integer'];
    }

    public function scopePublies(Builder $query): Builder
    {
        return $query->where('statut', 'publie');
    }

    public function reservation(): BelongsTo
    {
        return $this->belongsTo(Reservation::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class)->withTrashed();
    }
}
