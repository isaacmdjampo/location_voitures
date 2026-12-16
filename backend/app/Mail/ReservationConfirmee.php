<?php

namespace App\Mail;

use App\Enums\MethodePaiement;
use App\Support\Calendrier;
use App\Support\Format;
use App\Support\LiensReservation;
use Illuminate\Mail\Mailables\Attachment;

/** Paiement reçu : confirmation, reçu, documents à apporter et invitation d'agenda. */
class ReservationConfirmee extends MessageReservation
{
    protected function sujet(): string
    {
        return "C'est confirmé : {$this->vehicule()}, ".Format::dateCourte($this->r()->debut)." ({$this->r()->reference})";
    }

    protected function contenu(): array
    {
        $r = $this->r();
        $paiement = $r->paiements->where('statut', 'reussi')->sortByDesc('paye_le')->first();
        $lignesPaiement = [];
        if ($paiement) {
            $methode = MethodePaiement::tryFrom($paiement->methode)?->libelle() ?? $paiement->methode;
            $lignesPaiement[] = Format::prix($paiement->montant)." payés par {$methode} le ".Format::dateHeure($paiement->paye_le).'.';
            $lignesPaiement[] = "Reçu n° {$paiement->reference}.";
        }

        return [
            'preheader' => 'Paiement reçu. Rendez-vous le '.Format::dateHeure($r->debut).'.',
            'eyebrow' => 'Paiement reçu',
            'titre' => "C'est confirmé !",
            'intro' => [
                "Bonjour {$this->prenom()},",
                "Votre {$this->vehicule()} vous attend le ".Format::dateHeure($r->debut).'. Merci de votre confiance !',
            ],
            'alerte' => ['ton' => 'vert', 'texte' => 'Réservation confirmée et payée. Ajoutez-la à votre agenda avec le fichier joint.'],
            'bouton' => ['libelle' => 'Voir ma réservation', 'url' => $this->suivi()],
            'lien_secondaire' => ['libelle' => 'Télécharger le reçu', 'url' => LiensReservation::recu($r)],
            'recap' => $this->recap(),
            'blocs' => array_values(array_filter([
                $lignesPaiement ? ['titre' => 'Paiement', 'lignes' => $lignesPaiement, 'puces' => false] : null,
                $this->documents(),
                $r->avec_chauffeur ? ['titre' => 'Votre chauffeur', 'lignes' => ['Votre chauffeur vous appellera la veille pour confirmer l\'heure et le lieu de rendez-vous.'], 'puces' => false] : null,
                $this->annulation(),
            ])),
            'note' => 'Une question ou un changement ? Répondez simplement à cet e-mail ou appelez-nous.',
            'demo' => $this->estDemo(),
        ];
    }

    public function attachments(): array
    {
        $r = $this->r();

        return [
            Attachment::fromData(fn () => Calendrier::ics($r), "locavia-{$r->reference}.ics")->withMime('text/calendar; charset=utf-8'),
        ];
    }
}
