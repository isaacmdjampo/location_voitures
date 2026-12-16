<?php

namespace Database\Seeders;

use App\Models\Assurance;
use App\Models\CodePromo;
use App\Models\Extra;
use App\Models\RemiseDuree;
use Illuminate\Database\Seeder;

class TarificationSeeder extends Seeder
{
    public function run(): void
    {
        $extras = [
            ['gps', 'GPS', 'Navigation hors ligne avec cartes de Côte d\'Ivoire à jour.', 'map', 'par_jour', 2000, 20000, 1],
            ['siege_bebe', 'Siège bébé', 'Siège homologué pour les enfants de 0 à 4 ans.', 'baby', 'par_jour', 3000, 30000, 2],
            ['rehausseur', 'Rehausseur', 'Pour les enfants de 4 à 10 ans.', 'child', 'par_jour', 2000, 20000, 2],
            ['conducteur_additionnel', 'Conducteur additionnel', 'Un second conducteur couvert par l\'assurance.', 'user-plus', 'par_jour', 5000, 50000, 2],
            ['wifi_4g', 'Wi-Fi 4G embarqué', 'Internet illimité pour 5 appareils.', 'wifi', 'par_jour', 3000, 30000, 1],
            ['plein_inclus', 'Plein inclus', 'Rendez le véhicule sans refaire le plein.', 'fuel', 'forfait', 25000, null, 1],
        ];
        foreach ($extras as $i => [$code, $nom, $description, $icone, $type, $prix, $plafond, $max]) {
            Extra::updateOrCreate(['code' => $code], [
                'nom' => $nom, 'description' => $description, 'icone' => $icone, 'type_tarif' => $type,
                'prix' => $prix, 'plafond' => $plafond, 'quantite_max' => $max, 'actif' => true, 'ordre' => $i + 1,
            ]);
        }

        $assurances = [
            ['essentielle', 'Essentielle', 'Responsabilité civile et assistance de base, incluses dans le prix.', 0, 500000, ['Responsabilité civile', 'Assistance panne 7j/7'], false],
            ['confort', 'Confort', 'Franchise réduite et assistance 24 h/24.', 7500, 150000, ['Responsabilité civile', 'Franchise réduite à 150 000 FCFA', 'Assistance 24h/24', 'Vol et incendie'], true],
            ['serenite', 'Sérénité', 'Zéro franchise : vous ne payez rien en cas de sinistre.', 12500, 0, ['Responsabilité civile', 'Franchise à 0 FCFA', 'Assistance 24h/24', 'Vol et incendie', 'Bris de glace et pneus', 'Véhicule de remplacement'], false],
        ];
        foreach ($assurances as $i => [$code, $nom, $description, $prix, $franchise, $couvertures, $recommandee]) {
            Assurance::updateOrCreate(['code' => $code], [
                'nom' => $nom, 'description' => $description, 'prix_jour' => $prix, 'franchise' => $franchise,
                'couvertures' => $couvertures, 'recommandee' => $recommandee, 'actif' => true, 'ordre' => $i + 1,
            ]);
        }

        foreach ([[3, 5, '3 jours et plus'], [7, 10, 'Semaine'], [14, 15, '2 semaines et plus'], [30, 25, 'Mois']] as [$jours, $pct, $libelle]) {
            RemiseDuree::updateOrCreate(['jours_min' => $jours], ['pourcentage' => $pct, 'libelle' => $libelle]);
        }

        CodePromo::updateOrCreate(['code' => 'BIENVENUE10'], [
            'description' => '-10 % sur la première location', 'type' => 'pourcentage', 'valeur' => 10, 'montant_min' => 0, 'actif' => true,
        ]);
        CodePromo::updateOrCreate(['code' => 'WEEKEND'], [
            'description' => '5 000 FCFA offerts dès 50 000 FCFA', 'type' => 'montant', 'valeur' => 5000, 'montant_min' => 50000, 'actif' => true,
        ]);
    }
}
