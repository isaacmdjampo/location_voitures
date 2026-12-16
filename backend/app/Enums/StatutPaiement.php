<?php

namespace App\Enums;

enum StatutPaiement: string
{
    case NonPaye = 'non_paye';
    case Paye = 'paye';
    case Rembourse = 'rembourse';
    case PartiellementRembourse = 'partiellement_rembourse';

    public function libelle(): string
    {
        return match ($this) {
            self::NonPaye => 'Non payé',
            self::Paye => 'Payé',
            self::Rembourse => 'Remboursé',
            self::PartiellementRembourse => 'Partiellement remboursé',
        };
    }
}
