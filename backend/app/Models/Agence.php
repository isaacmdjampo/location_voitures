<?php

namespace App\Models;

use Carbon\CarbonInterface;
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

    /** Horaires du jour (ex. ['07:00', '21:00']) ou null si l'agence est fermée ce jour-là. */
    public function horairesDu(CarbonInterface $jour): ?array
    {
        if ($this->ouverte_24h) {
            return ['00:00', '24:00'];
        }
        $jours = ['dimanche', 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi'];
        $plage = $this->horaires[$jours[$jour->dayOfWeek]] ?? null;
        if (! $plage || ! str_contains($plage, '-')) {
            return null;
        }

        return array_map('trim', explode('-', $plage, 2));
    }

    /** L'agence peut-elle remettre ou reprendre un véhicule à ce moment précis ? */
    public function estOuverteA(CarbonInterface $moment): bool
    {
        $plage = $this->horairesDu($moment);
        if (! $plage) {
            return false;
        }
        $heure = $moment->format('H:i');

        return $heure >= $plage[0] && $heure <= $plage[1];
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
