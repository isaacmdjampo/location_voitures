<?php

use App\Mail\LiensReservations;
use App\Mail\RappelDepart;
use App\Mail\RappelPaiement;
use App\Mail\ReservationConfirmee;
use App\Mail\ReservationEnregistree;
use App\Mail\ReservationExpiree;
use App\Models\Reservation;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Les pages de connexion sont dans le site Vue : Laravel y renvoie les visiteurs non connectés.
Route::get('/connexion', fn () => redirect(rtrim(config('app.frontend_url'), '/').'/connexion'))->name('login');

// Aperçu des e-mails, uniquement en local : /dev/emails
if (app()->environment('local')) {
    Route::get('/dev/emails/{type?}', function (?string $type = null) {
        $types = [
            'enregistree' => ['Réservation enregistrée', ReservationEnregistree::class],
            'rappel-paiement' => ['Rappel de paiement', RappelPaiement::class],
            'confirmee' => ['Réservation confirmée (+ .ics)', ReservationConfirmee::class],
            'expiree' => ['Délai de paiement dépassé', ReservationExpiree::class],
            'rappel-depart' => ['Rappel de départ', RappelDepart::class],
            'retrouver' => ['Retrouver mes réservations', LiensReservations::class],
        ];
        $reservation = Reservation::whereHas('paiements', fn ($q) => $q->where('statut', 'reussi'))->latest()->first()
            ?? Reservation::latest()->first();

        if (! $type || ! isset($types[$type])) {
            $liens = collect($types)->map(fn ($t, $cle) => "<li><a href=\"/dev/emails/{$cle}\">{$t[0]}</a></li>")->implode('');

            return response('<meta charset="utf-8"><body style="font-family:sans-serif;padding:2rem"><h1>E-mails Locavia</h1>'
                .($reservation ? "<p>Exemple : réservation {$reservation->reference}</p><ul>{$liens}</ul>" : '<p>Faites d\'abord une réservation sur le site.</p>').'</body>');
        }
        abort_unless($reservation, 404, 'Aucune réservation pour l\'aperçu.');
        $classe = $types[$type][1];
        // Les e-mails d'avant paiement s'affichent avec une réservation non payée, si possible.
        if (in_array($type, ['enregistree', 'rappel-paiement', 'expiree'], true)) {
            $reservation = Reservation::where('statut_paiement', 'non_paye')->latest()->first() ?? $reservation;
        }

        return $type === 'retrouver'
            ? new $classe(Reservation::where('client_email', $reservation->client_email)->latest()->limit(3)->get())
            : new $classe($reservation);
    });
}
