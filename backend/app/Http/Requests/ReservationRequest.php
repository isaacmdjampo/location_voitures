<?php

namespace App\Http\Requests;

/**
 * Réservation : le devis + le conducteur principal.
 * Avec un compte, les champs vides sont complétés depuis le profil ; sans compte, tout est demandé.
 */
class ReservationRequest extends DevisRequest
{
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $user = $this->user('sanctum');
        if ($user) {
            $this->merge(array_filter([
                'client_prenom' => $this->client_prenom ?: $user->prenom,
                'client_nom' => $this->client_nom ?: $user->nom,
                'client_email' => $this->client_email ?: $user->email,
                'client_telephone' => $this->client_telephone ?: $user->telephone,
                'client_date_naissance' => $this->client_date_naissance ?: $user->date_naissance?->toDateString(),
                'permis_numero' => $this->permis_numero ?: $user->permis_numero,
                'permis_obtenu_le' => $this->permis_obtenu_le ?: $user->permis_obtenu_le?->toDateString(),
            ]));
        }
        if (is_string($this->client_email)) {
            $this->merge(['client_email' => mb_strtolower(trim($this->client_email))]);
        }
    }

    public function rules(): array
    {
        return parent::rules() + [
            'client_prenom' => ['required', 'string', 'max:80'],
            'client_nom' => ['required', 'string', 'max:80'],
            'client_email' => ['required', 'string', 'email', 'max:255'],
            'client_telephone' => ['required', 'string', 'max:30', 'regex:/^\+?[0-9 ().-]{8,}$/'],
            'client_date_naissance' => ['nullable', 'date', 'before:today'],
            'permis_numero' => ['nullable', 'string', 'max:50'],
            'permis_obtenu_le' => ['nullable', 'date', 'before_or_equal:today'],
            'notes_client' => ['nullable', 'string', 'max:1000'],
            'accepte_conditions' => ['accepted'],
        ];
    }

    public function attributes(): array
    {
        return parent::attributes() + [
            'client_prenom' => 'le prénom',
            'client_nom' => 'le nom',
            'client_email' => "l'adresse e-mail",
            'client_telephone' => 'le téléphone',
            'client_date_naissance' => 'la date de naissance',
            'permis_obtenu_le' => "la date d'obtention du permis",
            'accepte_conditions' => 'les conditions de location',
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'client_telephone.regex' => 'Indiquez un numéro de téléphone valide (ex. +225 07 00 00 00 00).',
        ];
    }
}
