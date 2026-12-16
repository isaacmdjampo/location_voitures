<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Support\Format;
use App\Support\LiensReservation;

/** Confirmation d'annulation, avec le détail du remboursement. */
class ReservationAnnulee extends MessageReservation
{
    public function __construct(Reservation $reservation, public ?array $conditions = null)
    {
        parent::__construct($reservation);
    }

    protected function sujet(): string
    {
        return "Réservation {$this->r()->reference} annulée";
    }

    protected function contenu(): array
    {
        $c = $this->conditions ?? ['montant_paye' => 0, 'frais' => 0, 'remboursement' => 0];
        $lignes = match (true) {
            $c['montant_paye'] === 0 => ['Aucun paiement n\'avait été effectué : vous ne devez rien.'],
            $c['remboursement'] === 0 => ['Le montant payé ('.Format::prix($c['montant_paye']).') n\'est pas remboursé, conformément à nos conditions.'],
            $c['frais'] === 0 => ['Remboursement intégral : '.Format::prix($c['remboursement']).', sur le moyen de paiement utilisé, sous 3 à 7 jours ouvrés.'],
            default => [
                'Annulation tardive : '.Format::prix($c['frais']).' sont retenus, selon nos conditions.',
                'Remboursement : '.Format::prix($c['remboursement']).', sur le moyen de paiement utilisé, sous 3 à 7 jours ouvrés.',
            ],
        };

        return [
            'preheader' => 'Votre annulation est bien prise en compte.',
            'eyebrow' => 'Annulation',
            'titre' => 'Votre réservation est annulée',
            'intro' => ($c['agence'] ?? false) ? array_values(array_filter([
                "Bonjour {$this->prenom()},",
                "Votre réservation {$this->r()->reference} ({$this->vehicule()}, ".Format::dateCourte($this->r()->debut).') a été annulée par notre agence.',
                ! empty($c['motif']) ? "Motif : {$c['motif']}" : null,
                'Nous sommes désolés pour ce contretemps. Pour toute question, répondez simplement à cet e-mail.',
            ])) : [
                "Bonjour {$this->prenom()},",
                "Nous confirmons l'annulation de votre réservation {$this->r()->reference} ({$this->vehicule()}, ".Format::dateCourte($this->r()->debut).'). Nous espérons vous revoir bientôt !',
            ],
            'bouton' => ['libelle' => 'Réserver une autre voiture', 'url' => LiensReservation::site('/vehicules')],
            'lien_secondaire' => ['libelle' => 'Voir le détail de la réservation', 'url' => $this->suivi()],
            'blocs' => [['titre' => 'Remboursement', 'lignes' => $lignes, 'puces' => false]],
            'note' => 'Vous n\'êtes pas à l\'origine de cette annulation ? Répondez immédiatement à cet e-mail.',
            'demo' => $this->estDemo(),
        ];
    }
}
