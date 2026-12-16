<?php

namespace App\Services;

use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Mail\LiensReservations;
use App\Mail\RappelDepart;
use App\Mail\RappelPaiement;
use App\Models\Parametre;
use App\Models\Reservation;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Envoi des e-mails liés aux réservations.
 * Un e-mail qui ne part pas ne doit jamais faire échouer une réservation ou un paiement :
 * l'erreur est journalisée, et la file d'attente réessaie d'elle-même.
 */
class EmailsReservation
{
    public function envoyer(Reservation $reservation, Mailable $message): void
    {
        try {
            Mail::to($reservation->client_email, trim("{$reservation->client_prenom} {$reservation->client_nom}"))->send($message);
        } catch (Throwable $e) {
            report($e);
        }
    }

    /** Rappel unique quelques minutes avant la fin du délai de paiement. */
    public function rappelsPaiement(): int
    {
        $minutes = (int) Parametre::valeur('rappel_paiement_minutes', 10);
        $candidates = Reservation::where('statut', StatutReservation::EnAttente->value)
            ->where('statut_paiement', StatutPaiement::NonPaye->value)
            ->whereNull('rappel_paiement_le')
            ->whereBetween('expire_le', [now()->addMinute(), now()->addMinutes($minutes)])
            // Inutile de relancer quelqu'un qui vient tout juste de réserver
            ->where('created_at', '<=', now()->subMinutes(5))
            ->get();

        return $this->envoyerUneFois($candidates, 'rappel_paiement_le', fn ($r) => new RappelPaiement($r));
    }

    /** La veille du départ (ou dans les 24 h), si la confirmation n'a pas été reçue à l'instant. */
    public function rappelsDepart(): int
    {
        $heures = (int) Parametre::valeur('rappel_depart_heures', 24);
        $candidates = Reservation::where('statut', StatutReservation::Confirmee->value)
            ->whereNull('rappel_depart_le')
            ->whereBetween('debut', [now(), now()->addHours($heures)])
            ->where(fn ($q) => $q->whereNull('confirmee_le')->orWhere('confirmee_le', '<=', now()->subHours(2)))
            ->get();

        return $this->envoyerUneFois($candidates, 'rappel_depart_le', fn ($r) => new RappelDepart($r));
    }

    /**
     * « J'ai perdu mon lien » : renvoie les liens de suivi des réservations récentes de cette adresse.
     * Ne dit jamais si l'adresse est connue (rien ne fuit) : l'appelant répond toujours la même chose.
     */
    public function retrouver(string $email): int
    {
        $liste = Reservation::where('client_email', $email)
            ->where('debut', '>=', now()->subDays(90))
            ->latest('debut')
            ->limit(10)
            ->get();

        if ($liste->isNotEmpty()) {
            try {
                Mail::to($email)->send(new LiensReservations($liste));
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $liste->count();
    }

    /** La colonne de date sert de verrou : même si deux tâches tournent en parallèle, un seul envoi. */
    private function envoyerUneFois($reservations, string $colonne, callable $message): int
    {
        $envoyes = 0;
        foreach ($reservations as $reservation) {
            $reserve = Reservation::whereKey($reservation->id)->whereNull($colonne)->update([$colonne => now()]);
            if ($reserve) {
                $this->envoyer($reservation, $message($reservation));
                $envoyes++;
            }
        }

        return $envoyes;
    }
}
