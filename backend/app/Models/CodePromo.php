<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CodePromo extends Model
{
    protected $table = 'codes_promo';

    protected $fillable = ['code', 'description', 'type', 'valeur', 'montant_min', 'debut', 'fin', 'utilisations_max', 'actif'];

    protected function casts(): array
    {
        return [
            'debut' => 'datetime',
            'fin' => 'datetime',
            'valeur' => 'integer',
            'montant_min' => 'integer',
            'utilisations' => 'integer',
            'utilisations_max' => 'integer',
            'actif' => 'boolean',
        ];
    }

    public function estValide(int $montant): bool
    {
        return $this->actif
            && (! $this->debut || $this->debut->isPast())
            && (! $this->fin || $this->fin->isFuture())
            && ($this->utilisations_max === null || $this->utilisations < $this->utilisations_max)
            && $montant >= $this->montant_min;
    }

    /** Montant de la remise (FCFA), jamais supérieur au montant. */
    public function remisePour(int $montant): int
    {
        $remise = $this->type === 'pourcentage'
            ? intdiv($montant * $this->valeur, 100)
            : $this->valeur;

        return min($remise, $montant);
    }
}
