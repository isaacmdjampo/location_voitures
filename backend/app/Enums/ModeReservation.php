<?php

namespace App\Enums;

/**
 * Réservation : le client bloque un véhicule pour une date future.
 * Location : le client part aujourd'hui (prise en charge le jour même).
 */
enum ModeReservation: string
{
    case Reservation = 'reservation';
    case Location = 'location';

    public function libelle(): string
    {
        return match ($this) {
            self::Reservation => 'Réservation',
            self::Location => 'Location immédiate',
        };
    }
}
