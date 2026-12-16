<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Paramètres de recherche du catalogue (tous facultatifs). */
class CatalogueRequest extends FormRequest
{
    public const TRIS = ['recommande', 'prix_asc', 'prix_desc', 'recent', 'populaire', 'note'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:80'],
            'categorie' => ['nullable', 'string', 'max:200'],    // un ou plusieurs slugs séparés par des virgules
            'carburant' => ['nullable', 'string', 'max:100'],
            'transmission' => ['nullable', 'string', 'in:automatique,manuelle'],
            'equipements' => ['nullable', 'string', 'max:300'],  // slugs séparés par des virgules
            'places_min' => ['nullable', 'integer', 'min:1', 'max:9'],
            'prix_min' => ['nullable', 'integer', 'min:0'],
            'prix_max' => ['nullable', 'integer', 'min:0'],
            'agence' => ['nullable', 'integer', 'exists:agences,id'],
            'chauffeur' => ['nullable', 'boolean'],
            'debut' => ['nullable', 'date', 'required_with:fin'],
            'fin' => ['nullable', 'date', 'required_with:debut', 'after:debut'],
            'tri' => ['nullable', 'in:'.implode(',', self::TRIS)],
            'par_page' => ['nullable', 'integer', 'min:1', 'max:48'],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function attributes(): array
    {
        return ['debut' => 'la date de départ', 'fin' => 'la date de retour', 'places_min' => 'le nombre de places'];
    }

    /** Valeur « a,b,c » → ['a','b','c']. */
    public function liste(string $cle): array
    {
        return array_values(array_filter(array_map('trim', explode(',', (string) $this->validated($cle)))));
    }
}
