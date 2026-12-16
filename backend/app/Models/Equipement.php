<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Equipement extends Model
{
    protected $fillable = ['nom', 'slug', 'icone'];

    public function vehicules(): BelongsToMany
    {
        return $this->belongsToMany(Vehicule::class);
    }
}
