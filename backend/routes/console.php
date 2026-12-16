<?php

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
