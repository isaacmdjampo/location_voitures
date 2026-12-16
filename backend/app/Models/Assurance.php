<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Assurance extends Model
{
    protected $fillable = ['code', 'nom', 'description', 'prix_jour', 'franchise', 'couvertures', 'recommandee', 'actif', 'ordre'];

    protected function casts(): array
    {
        return [
            'couvertures' => 'array',
            'prix_jour' => 'integer',
            'franchise' => 'integer',
            'recommandee' => 'boolean',
            'actif' => 'boolean',
        ];
    }
}
