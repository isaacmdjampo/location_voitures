<?php

namespace App\Enums;

/**
 * Moyens de paiement proposés en Côte d'Ivoire.
 * Préfixes des numéros (10 chiffres depuis 2021) : 07 Orange, 05 MTN, 01 Moov.
 */
enum MethodePaiement: string
{
    case OrangeMoney = 'orange_money';
    case MtnMomo = 'mtn_momo';
    case MoovMoney = 'moov_money';
    case Wave = 'wave';
    case Carte = 'carte';

    public function libelle(): string
    {
        return match ($this) {
            self::OrangeMoney => 'Orange Money',
            self::MtnMomo => 'MTN MoMo',
            self::MoovMoney => 'Moov Money',
            self::Wave => 'Wave',
            self::Carte => 'Carte bancaire',
        };
    }

    /** Préfixes acceptés pour le numéro (null = pas de numéro). */
    public function prefixes(): ?array
    {
        return match ($this) {
            self::OrangeMoney => ['07'],
            self::MtnMomo => ['05'],
            self::MoovMoney => ['01'],
            self::Wave => ['01', '05', '07'],
            self::Carte => null,
        };
    }

    public function estMobile(): bool
    {
        return $this !== self::Carte;
    }

    /**
     * Parcours de validation :
     * - code : le client génère un code sur son téléphone (Orange Money : #144*82#) et le saisit sur le site ;
     * - telephone : une demande arrive sur le téléphone, le client la valide avec son code secret ;
     * - carte : saisie de la carte.
     */
    public function parcours(): string
    {
        return match ($this) {
            self::OrangeMoney => 'code',
            self::MtnMomo, self::MoovMoney, self::Wave => 'telephone',
            self::Carte => 'carte',
        };
    }

    /** Encaissements au comptoir de l'agence (hors paiement en ligne). */
    public const AU_COMPTOIR = ['especes' => 'Espèces', 'tpe' => 'Carte bancaire (TPE agence)', 'mobile_money_agence' => 'Mobile Money (agence)'];

    /** Libellé de n'importe quelle méthode enregistrée, en ligne ou au comptoir. */
    public static function libelleDe(?string $methode): string
    {
        return self::tryFrom((string) $methode)?->libelle() ?? self::AU_COMPTOIR[$methode] ?? (string) $methode;
    }
}
