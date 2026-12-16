<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Support\Format;

/** Quelques minutes avant l'échéance, si le paiement n'est toujours pas fait. */
class RappelPaiement extends MessageReservation
{
    protected function minutes(): int
    {
        return max(1, (int) ceil(now()->diffInSeconds($this->r()->expire_le ?? now(), false) / 60));
    }

    protected function obsolete(Reservation $actuelle): bool
    {
        return ! $actuelle->estPayable();
    }

    protected function sujet(): string
    {
        return "Plus que {$this->minutes()} min pour confirmer votre {$this->vehicule()}";
    }

    protected function contenu(): array
    {
        $r = $this->r();
        $total = Format::prix($r->total);

        return [
            'preheader' => "Réglez {$total} avant ".Format::heure($r->expire_le).' pour garder votre voiture.',
            'eyebrow' => 'Rappel',
            'titre' => "Votre {$this->vehicule()} vous attend encore",
            'intro' => [
                "Bonjour {$this->prenom()},",
                "Votre réservation {$r->reference} n'est pas encore réglée. Il vous reste environ {$this->minutes()} minutes avant que la voiture soit remise en location.",
            ],
            'alerte' => ['ton' => 'ambre', 'texte' => 'À régler avant '.Format::heure($r->expire_le).' : '.$total.'.'],
            'bouton' => ['libelle' => "Payer {$total}", 'url' => $this->suivi()],
            'recap' => $this->recap(),
            'note' => 'Vous avez changé d\'avis ? Ignorez simplement ce message : la réservation sera annulée automatiquement, sans frais.',
            'demo' => $this->estDemo(),
        ];
    }
}
