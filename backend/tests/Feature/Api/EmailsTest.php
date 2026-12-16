<?php

use App\Mail\LiensReservations;
use App\Mail\RappelDepart;
use App\Mail\RappelPaiement;
use App\Mail\ReservationConfirmee;
use App\Mail\ReservationEnregistree;
use App\Mail\ReservationExpiree;
use App\Models\Reservation;
use App\Support\Calendrier;
use Illuminate\Mail\Mailer;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;

/*
| E-mails transactionnels. Horloge figée le lundi 1er mars 2027 à 10 h ;
| Toyota Corolla du mercredi 3 mars 10 h au samedi 6 mars 10 h (99 750 FCFA).
*/
beforeEach(function () {
    Mail::fake();
    $this->travelTo(Carbon::parse('2027-03-01 10:00'));
    $r = $this->postJson('/api/reservations', [
        'vehicule' => 'toyota-corolla', 'debut' => '2027-03-03 10:00', 'fin' => '2027-03-06 10:00',
        'client_prenom' => 'Adjoua', 'client_nom' => 'Kouassi', 'client_email' => 'adjoua@example.test',
        'client_telephone' => '+225 07 12 34 56 78', 'client_date_naissance' => '1990-01-01', 'accepte_conditions' => true,
    ])->assertCreated();
    $this->ref = $r->json('data.reference');
    $this->jeton = $r->json('acces.token');
});

function payerPourEmail(): void
{
    $p = test()->postJson('/api/reservations/'.test()->ref.'/paiements', ['methode' => 'carte'], ['X-Reservation-Token' => test()->jeton])->json('paiement.reference');
    test()->postJson("/api/paiements/{$p}/confirmer", ['numero' => '4242 4242 4242 4242', 'expiration' => '12/30', 'cvc' => '123'], ['X-Reservation-Token' => test()->jeton])->assertOk();
}

it('envoie le lien de suivi et le délai de paiement dès la réservation', function () {
    Mail::assertQueued(ReservationEnregistree::class, function (ReservationEnregistree $mail) {
        $html = $mail->render();

        return $mail->hasTo('adjoua@example.test')
            && $mail->envelope()->subject === "Réservation {$this->ref} : réglez avant 10:30 pour la confirmer"
            && str_contains($html, "/ma-reservation/{$this->ref}?t={$this->jeton}")
            && str_contains($html, "Payer 99\u{202F}750\u{202F}FCFA")
            && str_contains($html, 'Bonjour Adjoua');
    });
    Mail::assertQueuedCount(1);
});

it('confirme le paiement par e-mail avec l\'invitation d\'agenda, et seulement en cas de succès', function () {
    $p = $this->postJson("/api/reservations/{$this->ref}/paiements", ['methode' => 'orange_money', 'telephone' => '0712345678'], ['X-Reservation-Token' => $this->jeton])->json('paiement.reference');
    $this->postJson("/api/paiements/{$p}/confirmer", ['code' => '0000'], ['X-Reservation-Token' => $this->jeton])->assertStatus(422);
    Mail::assertNotQueued(ReservationConfirmee::class);

    $this->postJson("/api/paiements/{$p}/confirmer", ['code' => '4821'], ['X-Reservation-Token' => $this->jeton])->assertOk();
    Mail::assertQueued(ReservationConfirmee::class, function (ReservationConfirmee $mail) {
        $html = $mail->render();

        return $mail->hasTo('adjoua@example.test')
            && str_contains($html, 'Paiement reçu')
            && str_contains($html, 'payés par Orange Money')
            && str_contains($html, "/ma-reservation/{$this->ref}/recu?t=")
            && str_contains($html, 'Votre permis de conduire')
            && count($mail->attachments()) === 1;
    });

    $ics = Calendrier::ics(Reservation::where('reference', $this->ref)->first());
    expect($ics)->toContain('DTSTART:20270303T100000Z')
        ->toContain('DTEND:20270306T100000Z')
        ->toContain("UID:{$this->ref}@locavia")
        ->and(collect(explode("\r\n", $ics))->every(fn ($l) => strlen($l) <= 75))->toBeTrue();
});

it('prévient une seule fois quand le délai de paiement est dépassé', function () {
    $this->travel(31)->minutes();
    $this->artisan('reservations:expirer')->assertSuccessful();
    $this->artisan('reservations:expirer')->assertSuccessful();

    expect(Reservation::where('reference', $this->ref)->value('statut')->value)->toBe('annulee');
    Mail::assertQueued(ReservationExpiree::class, 1);
    Mail::assertQueued(ReservationExpiree::class, fn ($m) => str_contains($m->render(), 'Reprendre ma réservation'));
});

it('relance une seule fois avant la fin du délai de paiement', function () {
    $this->travel(10)->minutes();
    $this->artisan('reservations:rappels')->assertSuccessful();
    Mail::assertNotQueued(RappelPaiement::class); // trop tôt : 20 minutes restantes

    $this->travel(12)->minutes();
    $this->artisan('reservations:rappels')->assertSuccessful();
    $this->artisan('reservations:rappels')->assertSuccessful();
    Mail::assertQueued(RappelPaiement::class, 1);
    Mail::assertQueued(RappelPaiement::class, fn ($m) => $m->envelope()->subject === 'Plus que 8 min pour confirmer votre Toyota Corolla');
});

it('ne relance pas une réservation déjà payée, mais rappelle le départ la veille', function () {
    payerPourEmail();
    $this->travel(22)->minutes();
    $this->artisan('reservations:rappels');
    Mail::assertNotQueued(RappelPaiement::class);
    Mail::assertNotQueued(RappelDepart::class); // départ dans plus de 24 h

    $this->travelTo(Carbon::parse('2027-03-02 11:00'));
    $this->artisan('reservations:rappels');
    $this->artisan('reservations:rappels');
    Mail::assertQueued(RappelDepart::class, 1);
    Mail::assertQueued(RappelDepart::class, fn ($m) => $m->envelope()->subject === 'Demain à 10:00 : votre Toyota Corolla vous attend'
        && str_contains($m->render(), 'Où récupérer la voiture'));
});

it('renvoie les liens de suivi sans révéler si l\'adresse est connue', function () {
    $connue = $this->postJson('/api/reservations/retrouver', ['email' => 'ADJOUA@example.test '])->assertStatus(202)->json('message');
    $inconnue = $this->postJson('/api/reservations/retrouver', ['email' => 'personne@example.test'])->assertStatus(202)->json('message');

    expect($connue)->toBe($inconnue);
    Mail::assertQueued(LiensReservations::class, 1);
    Mail::assertQueued(LiensReservations::class, fn ($m) => $m->hasTo('adjoua@example.test')
        && str_contains($m->render(), "/ma-reservation/{$this->ref}?t={$this->jeton}"));

    $this->postJson('/api/reservations/retrouver', ['email' => 'pas-une-adresse'])->assertStatus(422)->assertJsonValidationErrors('email');
});

it('limite les demandes de liens pour une même adresse', function () {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/reservations/retrouver', ['email' => 'adjoua@example.test'])->assertStatus(202);
    }
    $this->postJson('/api/reservations/retrouver', ['email' => 'adjoua@example.test'])->assertStatus(429);
});

it('affiche chaque e-mail en HTML et en texte', function () {
    payerPourEmail();
    $r = Reservation::where('reference', $this->ref)->first();
    $messages = [new ReservationEnregistree($r), new RappelPaiement($r), new ReservationConfirmee($r), new ReservationExpiree($r), new RappelDepart($r), new LiensReservations(Reservation::where('id', $r->id)->get())];

    foreach ($messages as $m) {
        expect($m->render())->toContain('Locavia')->toContain('Abidjan');
        $texte = view('emails.message-texte', $m->donnees())->render();
        expect($texte)->toContain($this->ref)->not->toContain('<td');
    }
});

it('n\'envoie pas un e-mail devenu sans objet quand la file d\'attente a du retard', function () {
    $r = Reservation::where('reference', $this->ref)->first();
    $attente = new ReservationEnregistree($r);
    payerPourEmail();

    // Envoi réel avec le pilote « array » : on compte les messages réellement partis.
    $mailer = new Mailer('test', app('view'), new ArrayTransport);
    $mailer->alwaysFrom('contact@locavia.test', 'Locavia');
    $attente->to('adjoua@example.test')->send($mailer);
    (new ReservationConfirmee($r->fresh()))->to('adjoua@example.test')->send($mailer);

    $partis = $mailer->getSymfonyTransport()->messages();
    expect($partis)->toHaveCount(1)
        ->and($partis->first()->getOriginalMessage()->getSubject())->toStartWith("C'est confirmé");
});
