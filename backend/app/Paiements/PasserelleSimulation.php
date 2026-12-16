<?php

namespace App\Paiements;

use App\Enums\MethodePaiement;
use App\Models\Paiement;
use Illuminate\Support\Carbon;

/**
 * Paiement simulé : aucun argent n'est débité. Reproduit les parcours réels pour tester le site.
 *
 * Règles de test (affichées aussi sur le site en mode démonstration) :
 * - Orange Money : n'importe quel code à 4 chiffres est accepté, sauf 0000 (solde insuffisant).
 * - MTN, Moov, Wave : accepté, sauf si le numéro se termine par 00 (refus de l'opérateur).
 * - Carte : 4242 4242 4242 4242 est acceptée, 4000 0000 0000 0002 est refusée ;
 *   toute autre carte valide (contrôle de Luhn) est acceptée.
 */
class PasserelleSimulation implements Passerelle
{
    public const CARTE_REFUSEE = '4000000000000002';

    public function nom(): string
    {
        return 'simulation';
    }

    public function initier(Paiement $paiement): array
    {
        $methode = MethodePaiement::from($paiement->methode);
        $numero = $this->numeroLisible($paiement->telephone);

        return match ($methode->parcours()) {
            'code' => [
                'etape' => 'code',
                'message' => "Sur votre téléphone Orange ({$numero}), composez #144*82# puis suivez les instructions pour obtenir un code de paiement. Saisissez ce code ici.",
            ],
            'telephone' => [
                'etape' => 'telephone',
                'message' => "Une demande de paiement {$methode->libelle()} a été envoyée au {$numero}. Validez-la sur votre téléphone avec votre code secret.",
            ],
            default => [
                'etape' => 'carte',
                'message' => 'Saisissez les informations de votre carte Visa ou Mastercard.',
            ],
        };
    }

    public function confirmer(Paiement $paiement, array $saisie): ResultatPaiement
    {
        $methode = MethodePaiement::from($paiement->methode);

        return match ($methode->parcours()) {
            'code' => $this->parCode($saisie),
            'telephone' => str_ends_with((string) $paiement->telephone, '00')
                ? ResultatPaiement::refuse("Paiement refusé par {$methode->libelle()} : solde insuffisant. Rechargez votre compte ou choisissez un autre moyen.")
                : ResultatPaiement::reussi(['operateur' => $methode->libelle()]),
            default => $this->parCarte($saisie),
        };
    }

    private function parCode(array $saisie): ResultatPaiement
    {
        $code = preg_replace('/\D/', '', (string) ($saisie['code'] ?? ''));
        if (strlen($code) !== 4) {
            return ResultatPaiement::invalide('Le code de paiement compte 4 chiffres.', 'code');
        }
        if ($code === '0000') {
            return ResultatPaiement::refuse('Paiement refusé par Orange Money : solde insuffisant.', 'code');
        }

        return ResultatPaiement::reussi(['operateur' => 'Orange Money']);
    }

    private function parCarte(array $saisie): ResultatPaiement
    {
        $numero = preg_replace('/\D/', '', (string) ($saisie['numero'] ?? ''));
        if (strlen($numero) < 13 || strlen($numero) > 19 || ! self::luhn($numero)) {
            return ResultatPaiement::invalide('Ce numéro de carte est invalide. Vérifiez les 16 chiffres.', 'numero');
        }
        if (! preg_match('#^(0[1-9]|1[0-2])\s*/\s*(\d{2})$#', trim((string) ($saisie['expiration'] ?? '')), $m)) {
            return ResultatPaiement::invalide("Indiquez la date d'expiration au format MM/AA.", 'expiration');
        }
        $finDeValidite = Carbon::create(2000 + (int) $m[2], (int) $m[1], 1)->endOfMonth();
        if ($finDeValidite->isPast()) {
            return ResultatPaiement::invalide('Cette carte a expiré.', 'expiration');
        }
        if (! preg_match('/^\d{3,4}$/', (string) ($saisie['cvc'] ?? ''))) {
            return ResultatPaiement::invalide('Le cryptogramme compte 3 chiffres (au dos de la carte).', 'cvc');
        }

        // On ne garde jamais le numéro complet ni le cryptogramme.
        $details = ['marque' => self::marque($numero), 'fin' => substr($numero, -4)];
        if ($numero === self::CARTE_REFUSEE) {
            return ResultatPaiement::refuse('Carte refusée par votre banque. Essayez une autre carte ou le Mobile Money.', 'numero', $details);
        }

        return ResultatPaiement::reussi($details);
    }

    /** Indications affichées sur le site en mode démonstration. */
    public static function aide(MethodePaiement $methode): string
    {
        return match ($methode->parcours()) {
            'code' => 'Mode démonstration : saisissez n\'importe quel code à 4 chiffres (0000 simule un solde insuffisant).',
            'telephone' => 'Mode démonstration : la validation est simulée. Un numéro qui se termine par 00 simule un refus.',
            default => 'Mode démonstration : carte 4242 4242 4242 4242 (acceptée) ou 4000 0000 0000 0002 (refusée), date future, cryptogramme 123.',
        };
    }

    public static function luhn(string $numero): bool
    {
        $somme = 0;
        foreach (array_reverse(str_split($numero)) as $i => $chiffre) {
            $n = (int) $chiffre * ($i % 2 ? 2 : 1);
            $somme += $n > 9 ? $n - 9 : $n;
        }

        return $somme % 10 === 0;
    }

    private static function marque(string $numero): string
    {
        return match (true) {
            str_starts_with($numero, '4') => 'Visa',
            (bool) preg_match('/^(5[1-5]|2[2-7])/', $numero) => 'Mastercard',
            default => 'Carte',
        };
    }

    private function numeroLisible(?string $telephone): string
    {
        return $telephone ? trim(chunk_split($telephone, 2, ' ')) : '';
    }

    /** Simulation : le remboursement est toujours accepté (aucun argent réel n'a circulé). */
    public function rembourser(Paiement $paiement, int $montant): ResultatPaiement
    {
        return ResultatPaiement::reussi(['rembourse' => $montant, 'rembourse_le' => now()->toIso8601String()]);
    }
}
