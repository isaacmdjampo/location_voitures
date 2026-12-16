<?php

use App\Services\EmailsReservation;
use App\Services\ReservationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Réservations non payées dans le délai : annulées pour libérer le véhicule.
// (Les recherches de disponibilité les ignorent déjà dès l'échéance ; cette tâche met simplement les statuts à jour.)
Artisan::command('reservations:expirer', function (ReservationService $service) {
    $this->info($service->expirerImpayees().' réservation(s) non payée(s) annulée(s).');
})->purpose('Annule les réservations non payées dans le délai');

Schedule::command('reservations:expirer')->everyFiveMinutes()->withoutOverlapping();

// Rappels par e-mail : paiement bientôt échu, départ dans les 24 h (chacun n'est envoyé qu'une fois).
Artisan::command('reservations:rappels', function (EmailsReservation $emails) {
    $this->info($emails->rappelsPaiement().' rappel(s) de paiement, '.$emails->rappelsDepart().' rappel(s) de départ envoyés.');
})->purpose('Envoie les rappels de paiement et de départ');

Schedule::command('reservations:rappels')->everyFiveMinutes()->withoutOverlapping();
