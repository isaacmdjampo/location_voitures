<?php

namespace Database\Seeders;

use App\Models\Agence;
use App\Models\Categorie;
use App\Models\Equipement;
use App\Models\Vehicule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogueSeeder extends Seeder
{
    /** Prix par jour en FCFA (marché abidjanais), par modèle. */
    private const PRIX = [
        'Toyota Corolla' => 35000, 'Honda Civic' => 38000, 'Ford Focus' => 32000, 'BMW X5' => 120000,
        'Audi A4' => 65000, 'Mercedes GLC' => 100000, 'Volkswagen Golf' => 30000, 'Chevrolet Malibu' => 35000,
        'Renault Clio' => 25000, 'Peugeot 208' => 27000, 'Nissan Qashqai' => 50000, 'Kia Sportage' => 55000,
        'Hyundai Tucson' => 50000, 'Fiat 500' => 22000, 'Tesla Model 3' => 90000, 'Subaru Outback' => 48000,
    ];

    private const MISES_EN_AVANT = ['BMW X5', 'Mercedes GLC', 'Tesla Model 3', 'Audi A4', 'Kia Sportage', 'Toyota Corolla'];

    public function run(): void
    {
        $categories = collect([
            ['Citadine', 'Petite, agile et économique : idéale pour la ville.', 15000],
            ['Compacte', 'Polyvalente pour la ville comme pour la route.', 15000],
            ['Berline', 'Confort et espace pour les trajets professionnels.', 20000],
            ['SUV', 'Position haute, espace et robustesse sur tous les terrains.', 25000],
            ['Break', 'Le plus grand coffre pour les familles et les bagages.', 20000],
        ])->mapWithKeys(fn ($c, $i) => [$c[0] => Categorie::updateOrCreate(
            ['slug' => Str::slug($c[0])],
            ['nom' => $c[0], 'description' => $c[1], 'prix_chauffeur_jour' => $c[2], 'ordre' => $i + 1],
        )]);

        $agences = Agence::orderBy('id')->pluck('id')->all();
        $donnees = json_decode(file_get_contents(__DIR__.'/data/vehicules.json'), true);

        foreach ($donnees as $i => $v) {
            $nom = "{$v['marque']} {$v['modele']}";
            $prix = self::PRIX[$nom] ?? 35000;

            $vehicule = Vehicule::withTrashed()->updateOrCreate(['slug' => Str::slug($nom)], [
                'categorie_id' => $categories[$v['type']]->id,
                'agence_id' => $agences[$i % count($agences)],
                'marque' => $v['marque'],
                'modele' => $v['modele'],
                'annee' => $v['annee'],
                'immatriculation' => sprintf('%04d AB %02d', 1200 + $i * 37, 1 + $i % 3),
                'couleur' => $v['couleur'],
                'carburant' => Str::slug($v['carburant'], '_'),
                'transmission' => Str::slug($v['transmission'], '_'),
                'places' => $v['places'],
                'portes' => $v['portes'] ?? 5,
                'coffre_litres' => $v['coffre'],
                'puissance_ch' => $v['puissance'],
                'consommation' => $v['consommation'],
                'autonomie_km' => $v['autonomie'],
                'kilometrage' => $v['kilometrage'],
                'description' => $v['description'],
                'prix_jour' => $prix,
                'caution' => match (true) {
                    $prix < 40000 => 200000, $prix < 70000 => 300000, default => 500000
                },
                'km_inclus_jour' => $prix >= 90000 ? 300 : null,
                'age_minimum' => $prix >= 90000 ? 25 : 21,
                'permis_annees_min' => $prix >= 90000 ? 3 : 2,
                'chauffeur_disponible' => true,
                'statut' => $v['disponible'] ? 'disponible' : 'maintenance',
                'mise_en_avant' => in_array($nom, self::MISES_EN_AVANT, true),
                'actif' => true,
                'deleted_at' => null,
            ]);

            $vehicule->photos()->delete();
            $vehicule->photos()->create(['chemin' => $v['image'], 'alt' => $nom, 'ordre' => 0, 'principale' => true]);

            $ids = collect($v['equipements'])->map(function (string $nomEquipement) {
                $libelle = Str::ucfirst(trim($nomEquipement));

                return Equipement::firstOrCreate(['slug' => Str::slug($libelle)], ['nom' => $libelle])->id;
            });
            $vehicule->equipements()->sync($ids);
        }
    }
}
