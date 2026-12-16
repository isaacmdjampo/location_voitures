<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VehiculeBlocage extends Model
{
    protected $fillable = ['vehicule_id', 'debut', 'fin', 'motif'];

    protected function casts(): array
    {
        return ['debut' => 'datetime', 'fin' => 'datetime'];
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class);
    }
}
