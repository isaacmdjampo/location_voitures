<?php

namespace App\Mail;

use App\Models\Parametre;
use App\Models\Reservation;
use App\Support\Format;
use App\Support\LiensReservation;

/** E-mail lié à une réservation : récapitulatif, liens de suivi, documents à apporter. */
abstract class MessageReservation extends MessageLocavia
{
    public function __construct(public Reservation $reservation)
    {
        $this->afterCommit();
    }

    /**
     * Vérifié au moment de l'envoi (la file d'attente peut avoir du retard) :
     * un e-mail devenu sans objet, par exemple « payez avant 15 h » alors que c'est payé, n'est pas envoyé.
     */
    protected function obsolete(Reservation $actuelle): bool
    {
        return false;
    }

    public function send($mailer)
    {
        $actuelle = Reservation::find($this->reservation->getKey());
        if (! $actuelle || $this->obsolete($actuelle)) {
            return null;
        }

        return parent::send($mailer);
    }

    protected function r(): Reservation
    {
        return $this->reservation->loadMissing([
            'vehicule.photoPrincipale', 'vehicule.categorie', 'agenceDepart', 'agenceRetour', 'assurance', 'extras', 'paiements',
        ]);
    }

    protected function prenom(): string
    {
        return trim((string) $this->reservation->client_prenom) ?: 'et bienvenue';
    }

    protected function vehicule(): string
    {
        return (string) ($this->r()->vehicule?->nom ?? 'votre voiture');
    }

    protected function suivi(): string
    {
        return LiensReservation::suivi($this->reservation);
    }

    protected function estDemo(): bool
    {
        return $this->r()->paiements->contains(fn ($p) => $p->fournisseur === 'simulation')
            || config('services.paiement.fournisseur', 'simulation') === 'simulation';
    }

    /** Lieu de départ ou de retour, en une ligne. */
    protected function lieu(bool $depart): string
    {
        $r = $this->r();
        if ($depart && $r->livraison) {
            return "Livraison à l'adresse : {$r->adresse_livraison}";
        }
        if (! $depart && $r->recuperation) {
            return "Récupération à l'adresse : {$r->adresse_recuperation}";
        }
        $agence = $depart ? $r->agenceDepart : ($r->agenceRetour ?? $r->agenceDepart);

        return $agence ? trim("{$agence->nom} — {$agence->adresse}".($agence->commune ? ", {$agence->commune}" : '')) : 'Agence Locavia';
    }

    protected function recap(): array
    {
        $r = $this->r();
        $options = [];
        if ($r->assurance) {
            $options[] = "Protection {$r->assurance->nom}";
        }
        if ($r->avec_chauffeur) {
            $options[] = 'Avec chauffeur';
        }
        foreach ($r->extras as $extra) {
            $options[] = $extra->quantite > 1 ? "{$extra->nom} × {$extra->quantite}" : $extra->nom;
        }

        return [
            'reference' => $r->reference,
            'vehicule' => $this->vehicule(),
            'categorie' => $r->vehicule?->categorie?->nom,
            'photo' => LiensReservation::absolue($r->vehicule?->photoPrincipale?->url),
            'debut' => Format::dateCourte($r->debut),
            'fin' => Format::dateCourte($r->fin),
            'duree' => $r->nb_jours.' jour'.($r->nb_jours > 1 ? 's' : ''),
            'depart' => $this->lieu(true),
            'retour' => $this->lieu(false),
            'options' => $options,
            'total' => Format::prix($r->total),
            'total_eur' => Format::euros($r->total),
            'caution' => $r->caution ? Format::prix($r->caution) : null,
            'paye' => $r->statut_paiement->value === 'paye',
        ];
    }

    /** Ce que le client doit présenter au départ. */
    protected function documents(): array
    {
        $r = $this->r();
        $lignes = ["Votre pièce d'identité ou votre passeport"];
        if (! $r->avec_chauffeur) {
            $lignes[] = 'Votre permis de conduire, en cours de validité';
        }
        if ($r->caution) {
            $lignes[] = 'De quoi déposer la caution de '.Format::prix($r->caution).' (restituée au retour du véhicule)';
        }
        $lignes[] = "La référence {$r->reference} (cet e-mail suffit)";

        return ['titre' => 'À présenter le jour du départ', 'lignes' => $lignes, 'puces' => true];
    }

    protected function annulation(): ?array
    {
        $limite = $this->r()->debut->copy()->subHours((int) Parametre::valeur('annulation_gratuite_heures', 48));

        return $limite->isFuture()
            ? ['titre' => 'Annulation', 'lignes' => ['Annulation gratuite jusqu\'au '.Format::dateHeure($limite).'.'], 'puces' => false]
            : null;
    }
}
