<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categorie extends Model
{
    protected $table = 'categories';

    protected $fillable = ['nom', 'slug', 'description', 'prix_chauffeur_jour', 'ordre'];

    protected function casts(): array
    {
        return ['prix_chauffeur_jour' => 'integer', 'ordre' => 'integer'];
    }

    public function vehicules(): HasMany
    {
        return $this->hasMany(Vehicule::class);
    }
}
