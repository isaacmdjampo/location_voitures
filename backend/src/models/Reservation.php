<?php

namespace App\Models;

class Reservation extends Model
{
    protected $table = 'reservations';
    protected $fillable = [
        'vehicule_id', 'nom', 'email', 'telephone', 'lieu',
        'date_debut', 'date_fin', 'message', 'options',
        'prix_journalier', 'prix_total', 'status'
    ];
}
