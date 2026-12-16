<?php

namespace App\Paiements;

use App\Models\Paiement;

/**
 * Contrat d'un fournisseur de paiement (simulation aujourd'hui ; CinetPay, Paystack… plus tard).
 * Pour brancher un vrai fournisseur : créer une classe qui implémente ce contrat et la déclarer
 * dans config/services.php (clé paiement.fournisseur). Le reste de l'application ne change pas.
 */
interface Passerelle
{
    /** Nom enregistré dans paiements.fournisseur. */
    public function nom(): string;

    /**
     * Démarre le paiement (envoi de la demande à l'opérateur).
     *
     * @return array{etape: string, message: string}
     */
    public function initier(Paiement $paiement): array;

    /**
     * Finalise le paiement avec ce que le client a saisi (code, carte…).
     * Ne lève pas d'exception pour un refus : renvoie un résultat en échec avec son motif.
     */
    public function confirmer(Paiement $paiement, array $saisie): ResultatPaiement;

    /** Rembourse tout ou partie d'un paiement réussi (annulation). */
    public function rembourser(Paiement $paiement, int $montant): ResultatPaiement;
}
