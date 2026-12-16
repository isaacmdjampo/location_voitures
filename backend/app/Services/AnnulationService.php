<?php

namespace App\Services;

use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Mail\ReservationAnnulee;
use App\Models\CodePromo;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Paiements\Passerelle;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Annulation par le client (avec ou sans compte).
 *   - non payée : gratuite, à tout moment avant le départ ;
 *   - payée, jusqu'à N heures avant le départ (annulation_gratuite_heures) : remboursement intégral ;
 *   - payée, plus tard : une retenue de X % du total (frais_annulation_tardive_pourcentage), le reste est remboursé ;
 *   - une fois le départ passé : impossible en ligne, il faut contacter l'agence.
 *
 * L'agence peut aussi annuler (client absent, véhicule immobilisé…) : avec remboursement intégral, ou sans
 * remboursement (client absent au départ), y compris après l'heure de départ tant que la location n'a pas commencé.
 */
class AnnulationService
{
    public const MOTIF_CLIENT = 'Annulée par le client.';

    public const MOTIF_AGENCE = 'Annulée par l\'agence.';

    public function __construct(private Passerelle $passerelle, private EmailsReservation $emails) {}

    /** Ce que coûterait une annulation maintenant (affiché avant de confirmer). */
    /**
     * @param  bool|null  $agenceRembourse  null = annulation par le client ; true/false = par l'agence, avec ou sans remboursement
     */
    public function conditions(Reservation $reservation, ?bool $agenceRembourse = null): array
    {
        $heures = (int) Parametre::valeur('annulation_gratuite_heures', 48);
        $limite = $reservation->debut->copy()->subHours($heures);
        $paye = $reservation->statut_paiement === StatutPaiement::Paye ? $this->montantPaye($reservation) : 0;
        $gratuite = $paye === 0 || ($agenceRembourse ?? now()->lte($limite));
        $frais = match (true) {
            $gratuite => 0,
            $agenceRembourse === false => $paye,
            default => min($paye, (int) round($reservation->total * (int) Parametre::valeur('frais_annulation_tardive_pourcentage', 20) / 100)),
        };
        $raison = $this->raisonImpossible($reservation, $agenceRembourse !== null);

        return [
            'possible' => $raison === null,
            'raison' => $raison,
            'gratuite' => $gratuite,
            'limite_gratuite' => $limite->toIso8601String(),
            'montant_paye' => $paye,
            'frais' => $frais,
            'remboursement' => $paye - $frais,
        ];
    }

    public function annuler(Reservation $reservation, ?string $motif = null, ?bool $agenceRembourse = null): Reservation
    {
        $parAgence = $agenceRembourse !== null;
        [$reservation, $erreur, $conditions] = DB::transaction(function () use ($reservation, $motif, $agenceRembourse, $parAgence) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();
            if ($raison = $this->raisonImpossible($r, $parAgence)) {
                return [$r, $raison, null];
            }
            $conditions = $this->conditions($r, $agenceRembourse);

            // Remboursement : du paiement le plus récent au plus ancien, jusqu'au montant dû.
            $reste = $conditions['remboursement'];
            foreach ($r->paiements()->where('statut', 'reussi')->latest('paye_le')->lockForUpdate()->get() as $paiement) {
                if ($reste <= 0) {
                    break;
                }
                $montant = min($reste, $paiement->montant);
                $resultat = $this->passerelle->rembourser($paiement, $montant);
                if (! $resultat->reussi) {
                    // Rien n'est enregistré : la transaction est annulée et le client peut réessayer.
                    throw ValidationException::withMessages(['annulation' => 'Le remboursement n\'a pas pu être lancé. Réessayez ou contactez-nous.']);
                }
                $paiement->update([
                    'statut' => $montant === $paiement->montant ? 'rembourse' : 'reussi',
                    'donnees' => array_merge($paiement->donnees ?? [], $resultat->details),
                ]);
                $reste -= $montant;
            }

            $r->update([
                'statut' => StatutReservation::Annulee,
                'statut_paiement' => match (true) {
                    $conditions['montant_paye'] === 0 => $r->statut_paiement,
                    $conditions['frais'] === 0 => StatutPaiement::Rembourse,
                    $conditions['remboursement'] > 0 => StatutPaiement::PartiellementRembourse,
                    default => StatutPaiement::Paye,
                },
                'annulee_le' => now(),
                'expire_le' => null,
                'motif_annulation' => trim(($parAgence ? self::MOTIF_AGENCE : self::MOTIF_CLIENT).' '.mb_substr(trim((string) $motif), 0, 180)),
            ]);

            // Le code promo utilisé redevient disponible.
            if ($r->code_promo_id) {
                CodePromo::whereKey($r->code_promo_id)->where('utilisations', '>', 0)->decrement('utilisations');
            }

            return [$r, null, $conditions];
        });

        if ($erreur) {
            throw ValidationException::withMessages(['annulation' => $erreur]);
        }

        $this->emails->envoyer($reservation, new ReservationAnnulee($reservation, $conditions + ['agence' => $parAgence, 'motif' => $motif]));

        return $reservation;
    }

    private function raisonImpossible(Reservation $r, bool $parAgence = false): ?string
    {
        return match (true) {
            $r->statut === StatutReservation::Annulee => 'Cette réservation est déjà annulée.',
            $r->statut === StatutReservation::Refusee => 'Cette réservation a été refusée par l\'agence.',
            $r->statut === StatutReservation::EnCours => 'La location a commencé : contactez l\'agence pour la modifier.',
            $r->statut === StatutReservation::Terminee => 'Cette location est terminée.',
            ! $parAgence && $r->debut->isPast() => 'L\'heure de départ est passée : contactez l\'agence.',
            default => null,
        };
    }

    private function montantPaye(Reservation $r): int
    {
        return (int) $r->paiements()->where('statut', 'reussi')->sum('montant');
    }
}
