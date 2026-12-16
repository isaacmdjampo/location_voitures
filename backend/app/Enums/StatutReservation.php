<?php

namespace App\Enums;

enum StatutReservation: string
{
    case EnAttente = 'en_attente';
    case Confirmee = 'confirmee';
    case EnCours = 'en_cours';
    case Terminee = 'terminee';
    case Annulee = 'annulee';
    case Refusee = 'refusee';

    public function libelle(): string
    {
        return match ($this) {
            self::EnAttente => 'En attente',
            self::Confirmee => 'Confirmée',
            self::EnCours => 'En cours',
            self::Terminee => 'Terminée',
            self::Annulee => 'Annulée',
            self::Refusee => 'Refusée',
        };
    }

    /** Statuts qui occupent le véhicule sur la période. */
    public static function bloquants(): array
    {
        return [self::EnAttente->value, self::Confirmee->value, self::EnCours->value];
    }
}
