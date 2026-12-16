<?php

namespace App\Mail;

use App\Models\Reservation;
use App\Support\Format;

/** La veille (ou le jour même) du départ : où, quand, quoi apporter. */
class RappelDepart extends MessageReservation
{
    protected function obsolete(Reservation $actuelle): bool
    {
        return $actuelle->statut->value !== 'confirmee';
    }

    protected function quand(): string
    {
        $debut = $this->r()->debut;

        return match (true) {
            $debut->isToday() => "aujourd'hui à ".Format::heure($debut),
            $debut->isTomorrow() => 'demain à '.Format::heure($debut),
            default => 'le '.Format::dateHeure($debut),
        };
    }

    protected function sujet(): string
    {
        return ucfirst($this->quand())." : votre {$this->vehicule()} vous attend";
    }

    protected function contenu(): array
    {
        $r = $this->r();
        $agence = $r->agenceDepart;
        $lignesLieu = [$this->lieu(true)];
        if (! $r->livraison && $agence) {
            if ($agence->telephone) {
                $lignesLieu[] = "Téléphone de l'agence : {$agence->telephone}";
            }
            $lignesLieu[] = 'Itinéraire : https://www.google.com/maps/search/?api=1&query='.rawurlencode($agence->latitude ? "{$agence->latitude},{$agence->longitude}" : "{$agence->nom} {$agence->adresse} Abidjan");
        }
        if ($r->livraison) {
            $lignesLieu[] = 'Notre agent vous appelle 30 minutes avant d\'arriver.';
        }

        return [
            'preheader' => "Rendez-vous {$this->quand()}. Pensez à vos papiers.",
            'eyebrow' => 'Bientôt le départ',
            'titre' => match (true) {
                $r->debut->isToday() => 'C\'est aujourd\'hui !',
                $r->debut->isTomorrow() => 'C\'est demain !',
                default => 'Votre départ approche',
            },
            'intro' => [
                "Bonjour {$this->prenom()},",
                "Tout est prêt pour votre {$this->vehicule()}. Voici l'essentiel pour un départ rapide.",
            ],
            'bouton' => ['libelle' => 'Voir ma réservation', 'url' => $this->suivi()],
            'recap' => $this->recap(),
            'blocs' => [
                ['titre' => $r->livraison ? 'Livraison' : 'Où récupérer la voiture', 'lignes' => $lignesLieu, 'puces' => false],
                $this->documents(),
                ['titre' => 'Au retour', 'lignes' => ['Restitution prévue le '.Format::dateHeure($r->fin).'.', $this->lieu(false)], 'puces' => false],
            ],
            'note' => 'Un empêchement ? Prévenez-nous en répondant à cet e-mail.',
            'demo' => $this->estDemo(),
        ];
    }
}
