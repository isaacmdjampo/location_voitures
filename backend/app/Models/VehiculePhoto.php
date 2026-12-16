<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class VehiculePhoto extends Model
{
    protected $fillable = ['vehicule_id', 'chemin', 'alt', 'ordre', 'principale'];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return ['principale' => 'boolean', 'ordre' => 'integer'];
    }

    /** URL publique : le chemin peut être une URL externe ou un fichier du disque « public ». */
    protected function url(): Attribute
    {
        return Attribute::get(fn () => Str::startsWith($this->chemin, ['http://', 'https://'])
            ? $this->chemin
            : Storage::disk('public')->url($this->chemin));
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class);
    }
}
