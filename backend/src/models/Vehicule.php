<?php

namespace App\Models;

class Vehicule extends Model
{
    protected $table = 'vehicules';
    protected $fillable = [
        'nom', 'serie', 'marque', 'annee', 'prix', 'sieges', 'portes',
        'couleur', 'consommation', 'kilometrage', 'carburant', 'transmission',
        'type', 'coffre', 'puissance', 'disponibilite', 'garantieMonths',
        'description', 'image', 'autonomie'
    ];
}
