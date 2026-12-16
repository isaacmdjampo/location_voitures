<?php

namespace Database\Seeders;

use App\Models\Parametre;
use Illuminate\Database\Seeder;

class ParametreSeeder extends Seeder
{
    public function run(): void
    {
        $parametres = [
            ['devise_principale', 'XOF', 'string', 'Devise principale'],
            ['taux_eur', '655.957', 'string', 'Valeur d\'1 € en FCFA (parité fixe)'],
            ['annulation_gratuite_heures', '48', 'int', 'Annulation gratuite jusqu\'à N heures avant le départ'],
            ['frais_annulation_tardive_pourcentage', '20', 'int', 'Retenue en cas d\'annulation tardive (%)'],
            ['frais_livraison', '5000', 'int', 'Livraison du véhicule à une adresse à Abidjan (FCFA)'],
            ['frais_recuperation', '5000', 'int', 'Récupération du véhicule à une adresse (FCFA)'],
            ['battement_heures', '2', 'int', 'Temps de préparation entre deux locations (heures)'],
            ['location_delai_min_minutes', '60', 'int', 'Location immédiate : délai minimum avant la prise en charge'],
            ['reservation_jours_max', '365', 'int', 'Réservation possible jusqu\'à N jours à l\'avance'],
            ['livraison_delai_min_minutes', '120', 'int', 'Livraison à une adresse : délai minimum avant la remise du véhicule'],
            ['tolerance_retour_minutes', '59', 'int', 'Retard toléré avant de compter un jour de plus'],
            ['paiement_delai_minutes', '30', 'int', 'Délai pour payer avant que le véhicule soit libéré'],
            ['rappel_paiement_minutes', '10', 'int', 'Rappel par e-mail N minutes avant la fin du délai de paiement'],
            ['rappel_depart_heures', '24', 'int', 'Rappel par e-mail N heures avant le départ'],
            ['heure_ouverture', '07:00', 'string', 'Ouverture des agences'],
            ['heure_fermeture', '21:00', 'string', 'Fermeture des agences'],
            ['age_minimum_conducteur', '21', 'int', 'Âge minimum du conducteur'],
            ['telephone', '+225 27 22 00 00 00', 'string', 'Téléphone principal'],
            ['whatsapp', '+225 07 00 00 00 00', 'string', 'Numéro WhatsApp'],
            ['email_contact', 'contact@locavia.test', 'string', 'E-mail de contact'],
        ];

        foreach ($parametres as [$cle, $valeur, $type, $libelle]) {
            Parametre::updateOrCreate(['cle' => $cle], compact('valeur', 'type', 'libelle'));
        }
    }
}
