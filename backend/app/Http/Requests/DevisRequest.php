<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/** Paramètres d'un devis : véhicule, dates, options. Aucun montant n'est accepté du client. */
class DevisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->code_promo)) {
            $this->merge(['code_promo' => mb_strtoupper(trim($this->code_promo)) ?: null]);
        }
    }

    public function rules(): array
    {
        return [
            'vehicule' => ['required'],
            'debut' => ['required', 'date'],
            'fin' => ['required', 'date', 'after:debut'],
            'mode' => ['nullable', 'in:reservation,location'],
            'agence_retour_id' => ['nullable', 'integer'],
            'livraison' => ['boolean'],
            'adresse_livraison' => ['nullable', 'required_if:livraison,true,1', 'string', 'max:255'],
            'recuperation' => ['boolean'],
            'adresse_recuperation' => ['nullable', 'required_if:recuperation,true,1', 'string', 'max:255'],
            'avec_chauffeur' => ['boolean'],
            'assurance' => ['nullable', 'string', 'max:40'],
            'extras' => ['nullable', 'array', 'max:20'],
            'extras.*.code' => ['required', 'string', 'max:40'],
            'extras.*.quantite' => ['nullable', 'integer', 'min:0', 'max:10'],
            'code_promo' => ['nullable', 'string', 'max:40'],
        ];
    }

    public function attributes(): array
    {
        return [
            'vehicule' => 'le véhicule',
            'debut' => 'la date de départ',
            'fin' => 'la date de retour',
            'adresse_livraison' => "l'adresse de livraison",
            'adresse_recuperation' => "l'adresse de récupération",
            'code_promo' => 'le code promo',
        ];
    }

    public function messages(): array
    {
        return [
            'adresse_livraison.required_if' => "Indiquez l'adresse où vous livrer le véhicule.",
            'adresse_recuperation.required_if' => "Indiquez l'adresse où récupérer le véhicule.",
            'fin.after' => 'Le retour doit être après le départ.',
        ];
    }
}
