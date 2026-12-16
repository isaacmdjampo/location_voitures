<?php

namespace App\Services;

use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Mail\ReservationConfirmee;
use App\Models\Paiement;
use App\Models\Reservation;
use App\Models\Vehicule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Gestes du comptoir : remise des clés (départ), retour du véhicule, encaissement sur place.
 * Chaque geste verrouille la réservation : deux agents ne peuvent pas faire le même geste en même temps.
 */
class OperationsAgence
{
    public function __construct(private EmailsReservation $emails, private DisponibiliteService $disponibilite) {}

    /** Remise des clés : la location commence. Elle doit être payée (ou encaissée sur place avant). */
    public function demarrer(Reservation $reservation, array $etat): Reservation
    {
        return $this->verrouiller($reservation, function (Reservation $r) use ($etat) {
            if ($r->statut !== StatutReservation::Confirmee) {
                return 'Seule une réservation confirmée peut démarrer.';
            }
            if ($r->statut_paiement !== StatutPaiement::Paye) {
                return 'Encaissez d\'abord le paiement.';
            }
            if ($r->debut->copy()->startOfDay()->isFuture()) {
                return 'Le départ est prévu le '.$r->debut->format('d/m/Y').' : la remise des clés se fait le jour même.';
            }
            $r->update([
                'statut' => StatutReservation::EnCours,
                'prise_en_charge_le' => now(),
                'km_depart' => $etat['km'],
                'carburant_depart' => $etat['carburant'],
                'remarques_depart' => $etat['remarques'] ?? null,
            ]);
        });
    }

    /** Retour du véhicule : la location se termine, le compteur du véhicule est mis à jour. */
    public function terminer(Reservation $reservation, array $etat): Reservation
    {
        return $this->verrouiller($reservation, function (Reservation $r) use ($etat) {
            if ($r->statut !== StatutReservation::EnCours) {
                return 'Seule une location en cours peut être clôturée.';
            }
            if ($r->km_depart !== null && $etat['km'] < $r->km_depart) {
                return "Le kilométrage de retour ne peut pas être inférieur à celui du départ ({$r->km_depart} km).";
            }
            $r->update([
                'statut' => StatutReservation::Terminee,
                'restituee_le' => now(),
                'km_retour' => $etat['km'],
                'carburant_retour' => $etat['carburant'],
                'remarques_retour' => $etat['remarques'] ?? null,
            ]);
            Vehicule::whereKey($r->vehicule_id)->where('kilometrage', '<', $etat['km'])->update(['kilometrage' => $etat['km']]);
        });
    }

    /** Paiement reçu au comptoir (espèces, TPE, Mobile Money) : la réservation est confirmée. */
    public function encaisser(Reservation $reservation, string $methode, ?string $note = null): Reservation
    {
        $confirmee = false;
        $r = $this->verrouiller($reservation, function (Reservation $r) use ($methode, $note, &$confirmee) {
            if ($r->statut_paiement === StatutPaiement::Paye) {
                return 'Cette réservation est déjà payée.';
            }
            if (! $r->estPayable()) {
                return 'Cette réservation ne peut plus être encaissée.';
            }
            // Réservation expirée : la voiture a pu être reprise entre-temps.
            if ($r->statut === StatutReservation::Annulee || $r->expire_le?->isPast()) {
                $vehicule = Vehicule::whereKey($r->vehicule_id)->lockForUpdate()->firstOrFail();
                if (! $this->disponibilite->estLibre($vehicule, $r->debut, $r->fin, $r->id)) {
                    return 'La voiture a été réservée par un autre client sur ces dates.';
                }
            }
            Paiement::create([
                'reservation_id' => $r->id,
                'reference' => 'PAY-'.Str::upper(Str::random(10)),
                'methode' => $methode,
                'fournisseur' => 'agence',
                'montant' => $r->total,
                'statut' => 'reussi',
                'paye_le' => now(),
                'donnees' => array_filter(['encaisse_par' => auth()->id(), 'note' => $note]),
            ]);
            $r->update([
                'statut' => StatutReservation::Confirmee,
                'statut_paiement' => StatutPaiement::Paye,
                'confirmee_le' => now(),
                'expire_le' => null,
                'annulee_le' => null,
                'motif_annulation' => null,
            ]);
            $confirmee = true;
        });

        if ($confirmee) {
            $this->emails->envoyer($r, new ReservationConfirmee($r));
        }

        return $r;
    }

    /** Exécute un geste sous verrou ; le geste renvoie un message d'erreur, ou rien si tout s'est bien passé. */
    private function verrouiller(Reservation $reservation, callable $geste): Reservation
    {
        [$r, $erreur] = DB::transaction(function () use ($reservation, $geste) {
            $r = Reservation::whereKey($reservation->id)->lockForUpdate()->firstOrFail();

            return [$r, $geste($r)];
        });

        if ($erreur) {
            throw ValidationException::withMessages(['action' => $erreur]);
        }

        return $r->fresh();
    }
}
