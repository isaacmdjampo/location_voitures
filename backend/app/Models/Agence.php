<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agence extends Model
{
    protected $table = 'agences';

    protected $fillable = [
        'nom', 'slug', 'type', 'adresse', 'commune', 'ville', 'latitude', 'longitude',
        'telephone', 'whatsapp', 'email', 'horaires', 'ouverte_24h', 'livraison_possible',
        'frais_retour_autre_agence', 'actif',
    ];

    protected function casts(): array
    {
        return [
            'horaires' => 'array',
            'ouverte_24h' => 'boolean',
            'livraison_possible' => 'boolean',
            'actif' => 'boolean',
            'latitude' => 'float',
            'longitude' => 'float',
            'frais_retour_autre_agence' => 'integer',
        ];
    }

    public function scopeActives(Builder $query): Builder
    {
        return $query->where('actif', true);
    }

    public function vehicules(): HasMany
    {
        return $this->hasMany(Vehicule::class);
    }

    public function departs(): HasMany
    {
        return $this->hasMany(Reservation::class, 'agence_depart_id');
    }
}
