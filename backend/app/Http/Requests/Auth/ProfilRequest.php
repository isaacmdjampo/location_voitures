<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'prenom' => ['required', 'string', 'max:80'],
            'nom' => ['required', 'string', 'max:80'],
            'telephone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{8,}$/'],
            'date_naissance' => ['nullable', 'date', 'before:-18 years'],
            'permis_numero' => ['nullable', 'string', 'max:50'],
            'permis_obtenu_le' => ['nullable', 'date', 'before_or_equal:today'],
            'langue' => ['nullable', 'in:fr,en'],
            'devise' => ['nullable', 'in:XOF,EUR'],
        ];
    }

    public function attributes(): array
    {
        return ['date_naissance' => 'la date de naissance', 'permis_numero' => 'le numéro de permis', 'permis_obtenu_le' => 'la date d\'obtention du permis'];
    }

    public function messages(): array
    {
        return [
            'date_naissance.before' => 'Vous devez avoir au moins 18 ans.',
            'telephone.regex' => 'Indiquez un numéro de téléphone valide (ex. +225 07 00 00 00 00).',
        ];
    }
}
