<?php

namespace App\Models;

use App\Enums\StatutReservation;
use App\Enums\StatutVehicule;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Vehicule extends Model
{
    use SoftDeletes;

    protected $table = 'vehicules';

    protected $fillable = [
        'categorie_id', 'agence_id', 'marque', 'modele', 'slug', 'annee', 'immatriculation', 'couleur',
        'carburant', 'transmission', 'places', 'portes', 'coffre_litres', 'puissance_ch', 'consommation',
        'autonomie_km', 'kilometrage', 'description', 'prix_jour', 'caution', 'km_inclus_jour',
        'age_minimum', 'permis_annees_min', 'chauffeur_disponible', 'statut', 'mise_en_avant', 'actif',
    ];

    protected $appends = ['nom'];

    protected function casts(): array
    {
        return [
            'statut' => StatutVehicule::class,
            'annee' => 'integer',
            'places' => 'integer',
            'portes' => 'integer',
            'prix_jour' => 'integer',
            'caution' => 'integer',
            'kilometrage' => 'integer',
            'chauffeur_disponible' => 'boolean',
            'mise_en_avant' => 'boolean',
            'actif' => 'boolean',
        ];
    }

    protected function nom(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->marque} {$this->modele}"));
    }

    /** Les URL publiques acceptent le slug (« tesla-model-3 ») ou l'identifiant numérique. */
    public function resolveRouteBinding($value, $field = null)
    {
        if ($field) {
            return parent::resolveRouteBinding($value, $field);
        }

        return $this->where(ctype_digit((string) $value) ? 'id' : 'slug', $value)->firstOrFail();
    }

    // --- Relations ---------------------------------------------------------

    public function categorie(): BelongsTo
    {
        return $this->belongsTo(Categorie::class);
    }

    public function agence(): BelongsTo
    {
        return $this->belongsTo(Agence::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(VehiculePhoto::class)->orderByDesc('principale')->orderBy('ordre');
    }

    public function photoPrincipale(): HasOne
    {
        return $this->hasOne(VehiculePhoto::class)->ofMany(['principale' => 'max', 'id' => 'min']);
    }

    public function equipements(): BelongsToMany
    {
        return $this->belongsToMany(Equipement::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function blocages(): HasMany
    {
        return $this->hasMany(VehiculeBlocage::class);
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class);
    }

    // --- Requêtes ----------------------------------------------------------

    /** Véhicules visibles par le public. */
    public function scopeEnLigne(Builder $query): Builder
    {
        return $query->where('actif', true)->where('statut', StatutVehicule::Disponible->value);
    }

    /**
     * Véhicules libres sur toute la période [debut, fin[ :
     * aucune réservation active ni aucun blocage ne chevauche la période.
     */
    public function scopeLibresEntre(Builder $query, \DateTimeInterface|string $debut, \DateTimeInterface|string $fin): Builder
    {
        return $query
            ->whereDoesntHave('reservations', fn (Builder $r) => $r
                ->whereIn('statut', StatutReservation::bloquants())
                ->where('debut', '<', $fin)
                ->where('fin', '>', $debut))
            ->whereDoesntHave('blocages', fn (Builder $b) => $b
                ->where('debut', '<', $fin)
                ->where('fin', '>', $debut));
    }

    public function estLibreEntre(\DateTimeInterface|string $debut, \DateTimeInterface|string $fin, ?int $saufReservationId = null): bool
    {
        $occupe = $this->reservations()
            ->whereIn('statut', StatutReservation::bloquants())
            ->when($saufReservationId, fn (Builder $q) => $q->whereKeyNot($saufReservationId))
            ->where('debut', '<', $fin)
            ->where('fin', '>', $debut)
            ->exists();

        $bloque = $this->blocages()->where('debut', '<', $fin)->where('fin', '>', $debut)->exists();

        return ! $occupe && ! $bloque;
    }
}
