<?php

namespace App\Paiements;

final class ResultatPaiement
{
    /**
     * @param  string|null  $champ  champ du formulaire à mettre en évidence en cas de refus
     * @param  array  $details  informations non sensibles conservées (opérateur, 4 derniers chiffres…)
     */
    private function __construct(
        public readonly bool $reussi,
        public readonly ?string $motif = null,
        public readonly ?string $champ = null,
        public readonly array $details = [],
        public readonly bool $compteCommeTentative = true,
    ) {}

    public static function reussi(array $details = []): self
    {
        return new self(true, null, null, $details);
    }

    /** Refus de l'opérateur ou de la banque (compte comme une tentative). */
    public static function refuse(string $motif, ?string $champ = null, array $details = []): self
    {
        return new self(false, $motif, $champ, $details);
    }

    /** Saisie mal formée (code incomplet, numéro de carte invalide…) : à corriger, ne compte pas. */
    public static function invalide(string $motif, string $champ): self
    {
        return new self(false, $motif, $champ, [], false);
    }
}
