<?php

namespace App\Mail;

use App\Support\Format;
use App\Support\LiensReservation;
use Illuminate\Database\Eloquent\Collection;

/** « J'ai perdu mon lien » : toutes les réservations faites avec cette adresse, avec leur lien de suivi. */
class LiensReservations extends MessageLocavia
{
    public function __construct(public Collection $liste)
    {
        $this->afterCommit();
    }

    protected function sujet(): string
    {
        return $this->liste->count() > 1 ? 'Vos réservations Locavia' : "Votre réservation Locavia {$this->liste->first()?->reference}";
    }

    protected function contenu(): array
    {
        $this->liste->loadMissing('vehicule');

        return [
            'preheader' => 'Les liens pour suivre et payer vos réservations.',
            'eyebrow' => 'Ma réservation',
            'titre' => 'Retrouvez vos réservations',
            'intro' => [
                'Bonjour,',
                'Vous avez demandé à retrouver vos réservations. Cliquez sur l\'une d\'elles pour la suivre, la payer ou télécharger votre reçu.',
            ],
            'reservations' => $this->liste->map(fn ($r) => [
                'reference' => $r->reference,
                'vehicule' => $r->vehicule?->nom,
                'dates' => Format::dateCourte($r->debut).' → '.Format::dateCourte($r->fin),
                'statut' => $r->statut->libelle(),
                'url' => LiensReservation::suivi($r),
            ])->all(),
            'note' => 'Vous n\'êtes pas à l\'origine de cette demande ? Ignorez ce message : vos réservations restent protégées.',
        ];
    }
}
