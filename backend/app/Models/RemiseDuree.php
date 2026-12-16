<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RemiseDuree extends Model
{
    protected $table = 'remises_duree';

    protected $fillable = ['jours_min', 'pourcentage', 'libelle'];

    protected function casts(): array
    {
        return ['jours_min' => 'integer', 'pourcentage' => 'integer'];
    }

    /** Meilleure remise applicable pour un nombre de jours. */
    public static function pour(int $jours): ?self
    {
        return static::where('jours_min', '<=', $jours)->orderByDesc('jours_min')->first();
    }
}
