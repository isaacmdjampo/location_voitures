<?php

namespace App\Mail;

use App\Models\Parametre;
use App\Support\LiensReservation;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Queue\SerializesModels;

/**
 * Base des e-mails Locavia : un seul gabarit (emails/message), une version texte,
 * envoi en file d'attente après la validation de la transaction en base.
 *
 * Chaque e-mail décrit son contenu dans contenu() :
 *   preheader, eyebrow, titre, intro[], alerte{ton, texte}, bouton{libelle, url},
 *   lien_secondaire{libelle, url}, recap{…}, blocs[{titre, lignes[], puces}], reservations[], note, demo
 */
abstract class MessageLocavia extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    /** Si la réservation a été supprimée entre-temps, l'e-mail est simplement abandonné. */
    public bool $deleteWhenMissingModels = true;

    public int $tries = 3;

    public array $backoff = [60, 300];

    abstract protected function sujet(): string;

    abstract protected function contenu(): array;

    public function envelope(): Envelope
    {
        $contact = (string) Parametre::valeur('email_contact', config('mail.from.address'));

        return new Envelope(
            subject: $this->sujet(),
            replyTo: [new Address($contact, 'Locavia')],
            tags: [class_basename($this)],
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.message',
            text: 'emails.message-texte',
            with: $this->donnees(),
        );
    }

    public function donnees(): array
    {
        return self::completer($this->contenu());
    }

    /** Valeurs par défaut du gabarit (utilisé aussi par les e-mails de compte : vérification, mot de passe). */
    public static function completer(array $contenu): array
    {
        return array_merge([
            'preheader' => '', 'eyebrow' => null, 'titre' => '', 'intro' => [], 'alerte' => null,
            'bouton' => null, 'lien_secondaire' => null, 'recap' => null, 'blocs' => [],
            'reservations' => [], 'note' => null, 'demo' => false,
        ], $contenu, ['contact' => self::contact()]);
    }

    /** Message de notification (comptes) mis en forme avec le gabarit Locavia. */
    public static function notification(string $sujet, array $contenu): MailMessage
    {
        $message = (new MailMessage)
            ->subject($sujet)
            ->view(['html' => 'emails.message', 'text' => 'emails.message-texte'], self::completer($contenu));
        // Le lien principal reste lisible par les outils et les tests, comme pour un message Laravel classique.
        $message->actionText = $contenu['bouton']['libelle'] ?? null;
        $message->actionUrl = $contenu['bouton']['url'] ?? null;

        return $message;
    }

    /** Coordonnées affichées en pied de message. */
    public static function contact(): array
    {
        return [
            'telephone' => (string) Parametre::valeur('telephone', '+225 27 22 00 00 00'),
            'whatsapp' => (string) Parametre::valeur('whatsapp', ''),
            'email' => (string) Parametre::valeur('email_contact', config('mail.from.address')),
            'site' => LiensReservation::site(),
        ];
    }
}
