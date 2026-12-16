<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Parametre extends Model
{
    protected $fillable = ['cle', 'valeur', 'type', 'libelle'];

    /** Lit un réglage (mis en cache), converti selon son type. */
    public static function valeur(string $cle, mixed $defaut = null): mixed
    {
        $tous = Cache::rememberForever('parametres', fn () => static::all()->keyBy('cle'));
        $p = $tous->get($cle);
        if (! $p) {
            return $defaut;
        }

        return match ($p->type) {
            'int' => (int) $p->valeur,
            'bool' => filter_var($p->valeur, FILTER_VALIDATE_BOOLEAN),
            'json' => json_decode($p->valeur, true),
            default => $p->valeur,
        };
    }

    protected static function booted(): void
    {
        static::saved(fn () => Cache::forget('parametres'));
        static::deleted(fn () => Cache::forget('parametres'));
    }
}
