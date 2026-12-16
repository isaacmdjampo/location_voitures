<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Support\Format;
use App\Support\LiensReservation;

/** Délai de paiement dépassé : la réservation est annulée, mais peut encore être reprise si la voiture est libre. */
class ReservationExpiree extends MessageReservation
{
    protected function obsolete(Reservation $actuelle): bool
    {
        return ! $actuelle->estPayable();
    }

    protected function sujet(): string
    {
        return "Réservation {$this->r()->reference} annulée : paiement non reçu";
    }

    protected function contenu(): array
    {
        $r = $this->r();

        return [
            'preheader' => 'Vous pouvez encore la reprendre si la voiture est toujours libre.',
            'eyebrow' => 'Réservation annulée',
            'titre' => 'Le délai de paiement est dépassé',
            'intro' => [
                "Bonjour {$this->prenom()},",
                "Nous n'avons pas reçu le paiement de votre réservation {$r->reference} à temps : elle a été annulée et rien ne vous a été débité.",
                'Bonne nouvelle : tant que la voiture est libre sur vos dates, vous pouvez encore la régler depuis votre lien et elle redevient à vous.',
            ],
            'bouton' => ['libelle' => 'Reprendre ma réservation', 'url' => $this->suivi()],
            'lien_secondaire' => ['libelle' => 'Voir d\'autres voitures', 'url' => LiensReservation::site('/vehicules')],
            'recap' => $this->recap(),
            'note' => 'Prix garanti : '.Format::prix($r->total).' pour ces dates, tant que la voiture est disponible.',
            'demo' => $this->estDemo(),
        ];
    }
}
