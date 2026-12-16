<?php

namespace Database\Seeders;

use App\Models\Assurance;
use App\Models\Reservation;
use App\Models\Vehicule;
use App\Services\DisponibiliteService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

/**
 * Deux mois d'activité fictive pour que le tableau de bord de l'agence ait de quoi afficher :
 * locations passées, en cours, départs et retours du jour, réservations à venir, annulations.
 * Uniquement en local (jamais en test ni en production). Relancer ne duplique rien.
 */
class ActiviteDemoSeeder extends Seeder
{
    private const CLIENTS = [
        ['Kouadio', 'Assi'], ['Fatou', 'Diabaté'], ['Serge', 'N\'Guessan'], ['Mariam', 'Ouattara'], ['Jean-Marc', 'Gbagbo'],
        ['Adama', 'Koné'], ['Christelle', 'Aka'], ['Moussa', 'Traoré'], ['Estelle', 'Yao'], ['Didier', 'Bamba'],
        ['Awa', 'Cissé'], ['Hervé', 'Kouamé'], ['Salimata', 'Sanogo'], ['Patrick', 'Ehui'], ['Grâce', 'Amani'],
    ];

    private const METHODES = ['orange_money', 'orange_money', 'mtn_momo', 'wave', 'wave', 'moov_money', 'carte', 'especes'];

    public function run(): void
    {
        if (Reservation::count() >= 20) {
            return;
        }
        mt_srand(2026); // toujours les mêmes données
        $disponibilite = app(DisponibiliteService::class);
        $assurances = Assurance::all()->keyBy('code');
        $aujourdhui = Carbon::today();
        $n = 0;

        foreach (Vehicule::where('actif', true)->where('statut', 'disponible')->get() as $i => $vehicule) {
            $curseur = $aujourdhui->copy()->subDays(mt_rand(50, 62));
            while ($curseur->lt($aujourdhui->copy()->addDays(25))) {
                $jours = [1, 2, 2, 3, 3, 4, 5, 7][mt_rand(0, 7)];
                $debut = $curseur->copy()->setTime([8, 9, 10, 14, 16][mt_rand(0, 4)], 0);
                // Quelques départs et retours aujourd'hui, pour la vue « Aujourd'hui »
                if ($i < 2 && $debut->lt($aujourdhui) && $debut->copy()->addDays($jours + 3)->gt($aujourdhui)) {
                    $debut = $aujourdhui->copy()->setTime($i ? 16 : 11, 0);
                }
                $fin = $debut->copy()->addDays($jours);
                $curseur = $fin->copy()->startOfDay()->addDays(mt_rand(0, 4));

                if (! $disponibilite->estLibre($vehicule, $debut, $fin)) {
                    continue;
                }
                $this->creer($vehicule, $debut, $fin, $jours, $assurances, $n++);
            }
        }
    }

    private function creer(Vehicule $vehicule, Carbon $debut, Carbon $fin, int $jours, $assurances, int $n): void
    {
        $maintenant = now();
        $tirage = mt_rand(1, 100);
        $statut = match (true) {
            $fin->lt($maintenant) => $tirage <= 88 ? 'terminee' : 'annulee',
            $debut->lte($maintenant) => 'en_cours',
            $tirage <= 10 => 'annulee',
            $tirage <= 22 && $debut->diffInDays($maintenant) < 20 => 'en_attente',
            default => 'confirmee',
        };
        $paye = in_array($statut, ['terminee', 'en_cours', 'confirmee'], true) || ($statut === 'annulee' && $tirage % 2 === 0);
        [$prenom, $nom] = self::CLIENTS[$n % count(self::CLIENTS)];
        $assurance = $assurances[['essentielle', 'confort', 'confort', 'serenite'][mt_rand(0, 3)]] ?? $assurances->first();
        $sousTotal = $vehicule->prix_jour * $jours;
        $remise = $jours >= 7 ? intdiv($sousTotal * 10, 100) : ($jours >= 3 ? intdiv($sousTotal * 5, 100) : 0);
        $totalAssurance = $assurance->prix_jour * $jours;
        $creeLe = $debut->copy()->subDays(mt_rand(1, 12))->setTime(mt_rand(7, 21), mt_rand(0, 59));
        if ($creeLe->gt($maintenant)) {
            // Réservée longtemps à l'avance : créée dans les 3 dernières semaines (pas toutes aujourd'hui)
            $creeLe = $maintenant->copy()->subMinutes(mt_rand(60, 21 * 24 * 60));
        }

        $reservation = new Reservation([
            'mode' => $debut->isSameDay($creeLe) ? 'location' : 'reservation',
            'vehicule_id' => $vehicule->id,
            'agence_depart_id' => $vehicule->agence_id,
            'agence_retour_id' => $vehicule->agence_id,
            'debut' => $debut,
            'fin' => $fin,
            'avec_chauffeur' => mt_rand(1, 10) === 1,
            'assurance_id' => $assurance->id,
            'client_prenom' => $prenom,
            'client_nom' => $nom,
            'client_email' => strtolower(iconv('UTF-8', 'ASCII//TRANSLIT', "{$prenom}.{$nom}")).'@example.test',
            'client_telephone' => '+225 '.['07', '05', '01'][mt_rand(0, 2)].' '.mt_rand(10, 99).' '.mt_rand(10, 99).' '.mt_rand(10, 99).' '.mt_rand(10, 99),
            'client_date_naissance' => Carbon::create(mt_rand(1970, 2001), mt_rand(1, 12), mt_rand(1, 28)),
            'nb_jours' => $jours,
            'prix_jour' => $vehicule->prix_jour,
            'sous_total_location' => $sousTotal,
            'remise_duree' => $remise,
            'total_assurance' => $totalAssurance,
            'total' => $sousTotal - $remise + $totalAssurance,
            'caution' => $vehicule->caution,
            'km_inclus' => $vehicule->km_inclus_jour ? $vehicule->km_inclus_jour * $jours : null,
            'statut' => $statut,
            'statut_paiement' => $statut === 'annulee' && $paye ? 'rembourse' : ($paye ? 'paye' : 'non_paye'),
            'expire_le' => $statut === 'en_attente' ? $maintenant->copy()->addMinutes(mt_rand(8, 28)) : null,
            'confirmee_le' => $paye ? $creeLe->copy()->addMinutes(12) : null,
            'annulee_le' => $statut === 'annulee' ? $creeLe->copy()->addDays(1)->min($maintenant) : null,
            'motif_annulation' => $statut === 'annulee' ? ['Annulée par le client. Changement de programme', 'Paiement non reçu dans le délai.', 'Annulée par le client. Erreur de dates'][mt_rand(0, 2)] : null,
            'prise_en_charge_le' => in_array($statut, ['en_cours', 'terminee'], true) ? $debut->copy()->addMinutes(mt_rand(0, 40)) : null,
            'restituee_le' => $statut === 'terminee' ? $fin->copy()->subMinutes(mt_rand(0, 50)) : null,
            'km_depart' => in_array($statut, ['en_cours', 'terminee'], true) ? $vehicule->kilometrage : null,
            'km_retour' => $statut === 'terminee' ? $vehicule->kilometrage + $jours * mt_rand(60, 220) : null,
            'carburant_depart' => in_array($statut, ['en_cours', 'terminee'], true) ? 4 : null,
            'carburant_retour' => $statut === 'terminee' ? mt_rand(2, 4) : null,
        ]);
        $reservation->created_at = $creeLe;
        $reservation->updated_at = $creeLe;
        $reservation->save();

        if ($statut === 'terminee') {
            $vehicule->update(['kilometrage' => $reservation->km_retour]);
        }
        if ($paye) {
            $reservation->paiements()->create([
                'reference' => 'PAY-DEMO'.str_pad((string) $n, 4, '0', STR_PAD_LEFT),
                'methode' => $methode = self::METHODES[mt_rand(0, count(self::METHODES) - 1)],
                'fournisseur' => $methode === 'especes' ? 'agence' : 'simulation',
                'montant' => $reservation->total,
                'statut' => $statut === 'annulee' ? 'rembourse' : 'reussi',
                'telephone' => in_array($methode, ['carte', 'especes'], true) ? null : $reservation->client_telephone,
                'donnees' => $methode === 'carte' ? ['marque' => 'Visa', 'fin' => (string) mt_rand(1000, 9999)] : null,
                'paye_le' => $reservation->confirmee_le,
            ]);
        }
    }
}
