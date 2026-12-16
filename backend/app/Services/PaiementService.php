<?php

namespace App\Services;

use App\Enums\MethodePaiement;
use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Mail\ReservationConfirmee;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Vehicule;
use App\Paiements\Passerelle;
use App\Paiements\ResultatPaiement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Paiement d'une réservation en deux temps :
 *   1. initier  : le client choisit son moyen de paiement, la demande part chez l'opérateur ;
 *   2. confirmer : il valide (code, téléphone ou carte) ; la réservation passe à « confirmée ».
 * Le montant est toujours celui de la réservation : le navigateur ne l'envoie jamais.
 */
class PaiementService
{
    public const TENTATIVES_MAX = 3;

    public function __construct(private Passerelle $passerelle, private DisponibiliteService $disponibilite, private EmailsReservation $emails) {}

    public function passerelle(): Passerelle
    {
        return $this->passerelle;
    }

    /**
     * @return array{0: Paiement, 1: array{etape: string, message: string}}
     *
     * @throws ValidationException
     */
    public function initier(Reservation $reservation, MethodePaiement $methode, ?string $telephone): array
    {
        if (! $reservation->estPayable()) {
            throw ValidationException::withMessages(['paiement' => $this->raisonNonPayable($reservation)]);
        }
        $telephone = $methode->estMobile() ? $this->numero($telephone, $methode) : null;

        // Une seule demande en cours à la fois : les précédentes sont abandonnées.
        $reservation->paiements()->where('statut', 'en_attente')->update(['statut' => 'abandonne', 'updated_at' => now()]);

        $paiement = $reservation->paiements()->create([
            'reference' => 'PAY-'.Str::upper(Str::random(10)),
            'methode' => $methode->value,
            'fournisseur' => $this->passerelle->nom(),
            'montant' => $reservation->total,
            'devise' => $reservation->devise,
            'statut' => 'en_attente',
            'telephone' => $telephone,
        ]);

        return [$paiement, $this->passerelle->initier($paiement)];
    }

    /** @throws ValidationException */
    public function confirmer(Paiement $paiement, array $saisie): Reservation
    {
        // La transaction ne lève pas d'exception pour un refus : le paiement refusé doit rester enregistré.
        [$reservation, $erreur] = DB::transaction(function () use ($paiement, $saisie) {
            $reservation = Reservation::whereKey($paiement->reservation_id)->lockForUpdate()->firstOrFail();
            $paiement = Paiement::whereKey($paiement->id)->lockForUpdate()->firstOrFail();

            if ($reservation->statut_paiement === StatutPaiement::Paye) {
                return [$reservation, ['paiement' => 'Cette réservation est déjà payée.']];
            }
            if ($paiement->statut !== 'en_attente') {
                return [$reservation, ['paiement' => "Cette demande de paiement n'est plus valable. Recommencez le paiement."]];
            }
            if (! $reservation->estPayable()) {
                return [$reservation, ['paiement' => $this->raisonNonPayable($reservation)]];
            }
            if ($reservation->debut->isPast()) {
                $paiement->update(['statut' => 'echoue', 'donnees' => ['motif' => 'Départ passé']]);

                return [$reservation, ['paiement' => 'La date de départ est passée : faites une nouvelle réservation.']];
            }

            // Délai dépassé : on accepte encore le paiement si personne n'a pris la voiture entre-temps.
            if ($reservation->expire_le?->isPast() || $reservation->statut === StatutReservation::Annulee) {
                $vehicule = Vehicule::whereKey($reservation->vehicule_id)->lockForUpdate()->firstOrFail();
                if (! $this->disponibilite->estLibre($vehicule, $reservation->debut, $reservation->fin, $reservation->id)) {
                    $paiement->update(['statut' => 'echoue', 'donnees' => ['motif' => 'Délai dépassé, véhicule repris']]);

                    return [$reservation, ['paiement' => "Le délai de paiement est dépassé et la voiture a été réservée par quelqu'un d'autre. Aucun montant n'a été débité."]];
                }
            }

            $resultat = $this->passerelle->confirmer($paiement, $saisie);
            if (! $resultat->reussi) {
                return [$reservation, $this->enregistrerEchec($paiement, $resultat)];
            }

            $paiement->update(['statut' => 'reussi', 'paye_le' => now(), 'donnees' => $resultat->details]);
            $reservation->update([
                'statut' => StatutReservation::Confirmee,
                'statut_paiement' => StatutPaiement::Paye,
                'confirmee_le' => now(),
                'expire_le' => null,
                'annulee_le' => null,
                'motif_annulation' => null,
            ]);

            return [$reservation, null];
        });

        if ($erreur) {
            throw ValidationException::withMessages($erreur);
        }

        $this->emails->envoyer($reservation, new ReservationConfirmee($reservation));

        return $reservation;
    }

    /**
     * Saisie mal formée : rien ne change, le client corrige.
     * Refus : jusqu'à 3 essais sur la même demande (code ou carte), comme sur les vraies pages de paiement ;
     * une demande envoyée sur le téléphone (MTN, Moov, Wave) refusée doit, elle, être relancée.
     */
    private function enregistrerEchec(Paiement $paiement, ResultatPaiement $resultat): array
    {
        $champ = $resultat->champ ?? 'paiement';
        if (! $resultat->compteCommeTentative) {
            return [$champ => $resultat->motif];
        }

        $tentatives = (int) ($paiement->donnees['tentatives'] ?? 0) + 1;
        $donnees = ['tentatives' => $tentatives, 'motif' => $resultat->motif] + $resultat->details;
        $definitif = MethodePaiement::from($paiement->methode)->parcours() === 'telephone' || $tentatives >= self::TENTATIVES_MAX;
        $paiement->update(['statut' => $definitif ? 'echoue' : 'en_attente', 'donnees' => $donnees]);

        if ($definitif && $tentatives >= self::TENTATIVES_MAX && $resultat->champ) {
            return ['paiement' => "{$resultat->motif} Trop de tentatives : choisissez à nouveau votre moyen de paiement."];
        }

        return [$champ => $resultat->motif];
    }

    /** Numéro ivoirien à 10 chiffres, au bon préfixe pour l'opérateur choisi. */
    public function numero(?string $telephone, MethodePaiement $methode): string
    {
        $chiffres = preg_replace('/\D/', '', (string) $telephone);
        $chiffres = preg_replace('/^(00)?225(?=\d{10}$)/', '', $chiffres);
        if (strlen($chiffres) !== 10) {
            throw ValidationException::withMessages(['telephone' => 'Indiquez votre numéro à 10 chiffres (ex. 07 00 00 00 00).']);
        }
        $prefixes = $methode->prefixes() ?? [];
        if ($prefixes && ! in_array(substr($chiffres, 0, 2), $prefixes, true)) {
            $attendu = implode(', ', $prefixes);
            throw ValidationException::withMessages(['telephone' => "Ce numéro ne correspond pas à {$methode->libelle()} : il doit commencer par {$attendu}."]);
        }

        return $chiffres;
    }

    private function raisonNonPayable(Reservation $reservation): string
    {
        return match (true) {
            $reservation->statut_paiement === StatutPaiement::Paye => 'Cette réservation est déjà payée.',
            $reservation->statut === StatutReservation::Annulee => 'Cette réservation a été annulée.',
            default => "Cette réservation ne peut pas être payée en ligne. Contactez l'agence.",
        };
    }
}
