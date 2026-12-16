<?php

namespace Database\Seeders;

use App\Models\Agence;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AgenceSeeder extends Seeder
{
    public function run(): void
    {
        $semaine = ['lundi' => '07:00-21:00', 'mardi' => '07:00-21:00', 'mercredi' => '07:00-21:00', 'jeudi' => '07:00-21:00', 'vendredi' => '07:00-21:00', 'samedi' => '08:00-20:00', 'dimanche' => '09:00-18:00'];
        $h24 = array_fill_keys(array_keys($semaine), '00:00-24:00');

        $agences = [
            ['nom' => 'Locavia Plateau', 'type' => 'agence', 'adresse' => 'Avenue Chardy, Immeuble Alpha 2000', 'commune' => 'Plateau', 'latitude' => 5.3197, 'longitude' => -4.0168, 'horaires' => $semaine, 'frais' => 0],
            ['nom' => 'Locavia Cocody Riviera', 'type' => 'agence', 'adresse' => 'Boulevard Mitterrand, Riviera 2', 'commune' => 'Cocody', 'latitude' => 5.3600, 'longitude' => -3.9700, 'horaires' => $semaine, 'frais' => 0],
            ['nom' => 'Locavia Marcory Zone 4', 'type' => 'agence', 'adresse' => 'Rue du Dr Blanchard, Zone 4', 'commune' => 'Marcory', 'latitude' => 5.2930, 'longitude' => -3.9930, 'horaires' => $semaine, 'frais' => 0],
            ['nom' => 'Aéroport Félix-Houphouët-Boigny', 'type' => 'aeroport', 'adresse' => 'Hall des arrivées, comptoir Locavia', 'commune' => 'Port-Bouët', 'latitude' => 5.2561, 'longitude' => -3.9263, 'horaires' => $h24, 'h24' => true, 'frais' => 10000],
            ['nom' => 'Point relais Yopougon', 'type' => 'point_relais', 'adresse' => 'Carrefour Siporex', 'commune' => 'Yopougon', 'latitude' => 5.3450, 'longitude' => -4.0800, 'horaires' => $semaine, 'frais' => 5000],
        ];

        foreach ($agences as $i => $a) {
            Agence::updateOrCreate(['slug' => Str::slug($a['nom'])], [
                'nom' => $a['nom'],
                'type' => $a['type'],
                'adresse' => $a['adresse'],
                'commune' => $a['commune'],
                'ville' => 'Abidjan',
                'latitude' => $a['latitude'],
                'longitude' => $a['longitude'],
                'telephone' => '+225 27 22 00 00 0'.($i + 1),
                'whatsapp' => '+225 07 00 00 00 0'.($i + 1),
                'email' => Str::slug($a['commune']).'@locavia.test',
                'horaires' => $a['horaires'],
                'ouverte_24h' => $a['h24'] ?? false,
                'livraison_possible' => $a['type'] !== 'point_relais',
                'frais_retour_autre_agence' => $a['frais'],
                'actif' => true,
            ]);
        }
    }
}
