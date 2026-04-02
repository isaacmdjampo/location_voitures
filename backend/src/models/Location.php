<?php

namespace App\Models;

class Location extends Model
{
    protected $table = 'louer';
    protected $fillable = [
        'vehicule_id', 'nom', 'email', 'telephone', 'adresse',
        'date_debut', 'date_fin', 'message', 'options',
        'prix_journalier', 'prix_total', 'status'
    ];
}
