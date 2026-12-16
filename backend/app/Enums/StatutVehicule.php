<?php

namespace App\Enums;

enum StatutVehicule: string
{
    case Disponible = 'disponible';
    case Maintenance = 'maintenance';
    case HorsService = 'hors_service';

    public function libelle(): string
    {
        return match ($this) {
            self::Disponible => 'Disponible',
            self::Maintenance => 'En maintenance',
            self::HorsService => 'Hors service',
        };
    }
}
