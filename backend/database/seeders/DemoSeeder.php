<?php

namespace Database\Seeders;

use App\Models\Assurance;
use App\Models\Avis;
use App\Models\MessageContact;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/** Comptes et données de démonstration (environnement local uniquement). */
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('email', 'admin@locavia.test')->first() ?? new User;
        $admin->forceFill([
            'prenom' => 'Admin', 'nom' => 'Locavia', 'email' => 'admin@locavia.test',
            'telephone' => '+225 07 00 00 00 00', 'role' => 'admin', 'email_verified_at' => now(),
            'password' => env('ADMIN_PASSWORD', 'Locavia@2026'),
        ])->save();

        $client = User::where('email', 'client@locavia.test')->first() ?? new User;
        $client->forceFill([
            'prenom' => 'Aïcha', 'nom' => 'Koné', 'email' => 'client@locavia.test',
            'telephone' => '+225 07 11 22 33 44', 'role' => 'client', 'email_verified_at' => now(),
            'date_naissance' => '1994-05-12', 'permis_numero' => 'CI-2014-558812', 'permis_obtenu_le' => '2014-03-02',
            'password' => 'Client@2026',
        ])->save();

        if (Reservation::exists()) {
            return; // ne pas dupliquer les réservations si le seeder est relancé
        }

        $confort = Assurance::where('code', 'confort')->first();
        $v = fn (string $slug) => Vehicule::where('slug', $slug)->firstOrFail();
        $aujourdHui = Carbon::today();

        $exemples = [
            // [véhicule, début (jours depuis aujourd'hui), durée, mode, statut, paiement, client ou null, identité invité]
            ['toyota-corolla', -20, 4, 'reservation', 'terminee', 'paye', $client, null],
            ['bmw-x5', -2, 5, 'location', 'en_cours', 'paye', null, ['Marc', 'Kouassi', 'marc.kouassi@example.test', '+225 07 00 00 00 02']],
            ['tesla-model-3', 5, 3, 'reservation', 'confirmee', 'paye', $client, null],
            ['kia-sportage', 9, 7, 'reservation', 'en_attente', 'non_paye', null, ['Nadia', 'Yao', 'nadia.yao@example.test', '+225 05 00 00 00 03']],
            ['renault-clio', -8, 2, 'reservation', 'annulee', 'rembourse', null, ['Yann', 'Koffi', 'yann.koffi@example.test', '+225 05 00 00 00 05']],
        ];

        foreach ($exemples as [$slug, $decalage, $jours, $mode, $statut, $paiement, $compte, $invite]) {
            $vehicule = $v($slug);
            $debut = $aujourdHui->copy()->addDays($decalage)->setTime(9, 0);
            $sousTotal = $vehicule->prix_jour * $jours;
            $remise = $jours >= 3 ? intdiv($sousTotal * 5, 100) : 0;
            $assurance = $confort->prix_jour * $jours;

            $reservation = Reservation::create([
                'mode' => $mode,
                'user_id' => $compte?->id,
                'vehicule_id' => $vehicule->id,
                'agence_depart_id' => $vehicule->agence_id,
                'agence_retour_id' => $vehicule->agence_id,
                'debut' => $debut,
                'fin' => $debut->copy()->addDays($jours),
                'assurance_id' => $confort->id,
                'client_prenom' => $compte?->prenom ?? $invite[0],
                'client_nom' => $compte?->nom ?? $invite[1],
                'client_email' => $compte?->email ?? $invite[2],
                'client_telephone' => $compte?->telephone ?? $invite[3],
                'nb_jours' => $jours,
                'prix_jour' => $vehicule->prix_jour,
                'sous_total_location' => $sousTotal,
                'remise_duree' => $remise,
                'total_assurance' => $assurance,
                'total' => $sousTotal - $remise + $assurance,
                'caution' => $vehicule->caution,
                'statut' => $statut,
                'statut_paiement' => $paiement,
                'confirmee_le' => in_array($statut, ['confirmee', 'en_cours', 'terminee'], true) ? $debut->copy()->subDays(3) : null,
                'annulee_le' => $statut === 'annulee' ? $debut->copy()->subDays(4) : null,
                'motif_annulation' => $statut === 'annulee' ? 'Changement de programme' : null,
            ]);

            if ($paiement !== 'non_paye') {
                $reservation->paiements()->create([
                    'reference' => 'PAY-'.$reservation->reference,
                    'methode' => 'orange_money',
                    'fournisseur' => 'simulation',
                    'montant' => $reservation->total,
                    'statut' => $paiement === 'rembourse' ? 'rembourse' : 'reussi',
                    'telephone' => $reservation->client_telephone,
                    'paye_le' => $debut->copy()->subDays(3),
                ]);
            }

            if ($statut === 'terminee') {
                Avis::create([
                    'reservation_id' => $reservation->id, 'user_id' => $compte?->id, 'vehicule_id' => $vehicule->id,
                    'auteur' => 'Aïcha K.', 'note' => 5, 'statut' => 'publie',
                    'commentaire' => 'Voiture impeccable, livrée à l\'heure à Cocody. Je recommande !',
                ]);
            }
        }

        MessageContact::create([
            'nom' => 'Sophie Bamba', 'email' => 'sophie.bamba@example.test', 'telephone' => '+225 01 00 00 00 04',
            'sujet' => 'Question sur un véhicule', 'message' => 'La Toyota Corolla est-elle disponible pour le week-end prochain ?',
        ]);
        MessageContact::create([
            'nom' => 'Yann Koffi', 'email' => 'yann.koffi@example.test', 'telephone' => '+225 05 00 00 00 05',
            'sujet' => 'Modification de réservation', 'message' => 'Je souhaite modifier le lieu de prise en charge.',
            'statut' => 'repondu', 'repondu_le' => now()->subDay(),
        ]);
    }
}
