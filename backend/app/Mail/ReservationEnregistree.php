<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Support\Format;

/** Juste après la réservation : la voiture est mise de côté, il reste à payer. */
class ReservationEnregistree extends MessageReservation
{
    protected function obsolete(Reservation $actuelle): bool
    {
        return ! $actuelle->estPayable();
    }

    protected function sujet(): string
    {
        $r = $this->r();

        return $r->expire_le
            ? "Réservation {$r->reference} : réglez avant ".Format::heure($r->expire_le).' pour la confirmer'
            : "Réservation {$r->reference} enregistrée";
    }

    protected function contenu(): array
    {
        $r = $this->r();
        $total = Format::prix($r->total);
        $echeance = $r->expire_le ? Format::heure($r->expire_le) : null;

        return [
            'preheader' => $echeance ? "{$this->vehicule()} mise de côté jusqu'à {$echeance}. Réglez {$total} pour confirmer." : "Votre réservation {$r->reference} est enregistrée.",
            'eyebrow' => 'Réservation enregistrée',
            'titre' => "Votre {$this->vehicule()} est mise de côté",
            'intro' => [
                "Bonjour {$this->prenom()},",
                'Nous avons bien enregistré votre '.($r->mode->value === 'location' ? 'location' : 'réservation').'. Il ne reste plus qu\'à la régler pour la confirmer.',
            ],
            'alerte' => $echeance ? [
                'ton' => 'ambre',
                'texte' => "La voiture vous est réservée jusqu'à {$echeance}. Passé ce délai, elle est remise en location.",
            ] : null,
            'bouton' => ['libelle' => "Payer {$total}", 'url' => $this->suivi()],
            'recap' => $this->recap(),
            'blocs' => array_values(array_filter([
                ['titre' => 'Moyens de paiement', 'lignes' => ['Orange Money, MTN MoMo, Moov Money, Wave ou carte bancaire, depuis la page de votre réservation.'], 'puces' => false],
                $this->annulation(),
            ])),
            'note' => 'Ce lien personnel donne accès à votre réservation : ne le partagez pas. Vous pouvez aussi la retrouver avec votre adresse e-mail sur la page « Ma réservation ».',
            'demo' => $this->estDemo(),
        ];
    }
}
