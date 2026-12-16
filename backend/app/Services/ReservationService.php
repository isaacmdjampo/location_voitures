<?php

namespace App\Services;

use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Mail\ReservationEnregistree;
use App\Mail\ReservationExpiree;
use App\Models\CodePromo;
use App\Models\Parametre;
use App\Models\Reservation;
use App\Models\User;
use App\Models\Vehicule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Création d'une réservation (avec ou sans compte).
 *
 * Tout se passe dans une transaction qui verrouille la ligne du véhicule : deux clients qui valident
 * la même voiture au même instant ne peuvent pas l'obtenir tous les deux.
 */
class ReservationService
{
    public function __construct(private TarificationService $tarification, private EmailsReservation $emails) {}

    /**
     * @param  array  $donnees  données validées par ReservationRequest
     *
     * @throws ValidationException
     */
    public function creer(Vehicule $vehicule, array $donnees, ?User $user = null): Reservation
    {
        $debut = Carbon::parse($donnees['debut']);
        $fin = Carbon::parse($donnees['fin']);

        $reservation = DB::transaction(function () use ($vehicule, $donnees, $user, $debut, $fin) {
            $vehicule = Vehicule::whereKey($vehicule->id)->lockForUpdate()->firstOrFail();

            $devis = $this->tarification->devis($vehicule, $debut, $fin, $donnees);
            $erreurs = $devis['erreurs'] + $this->erreursConducteur($vehicule, $debut, $donnees, $devis['avec_chauffeur']);
            if ($erreurs) {
                throw ValidationException::withMessages($erreurs);
            }

            // Le code promo est compté au moment de la réservation, sous verrou, pour respecter sa limite d'utilisation.
            if ($devis['code_promo']) {
                $promo = CodePromo::whereKey($devis['code_promo']['id'])->lockForUpdate()->first();
                if (! $promo || ! $promo->estValide($devis['total'] + $devis['montants']['remise_promo'])) {
                    throw ValidationException::withMessages(['code_promo' => "Ce code promo n'est plus disponible."]);
                }
                $promo->increment('utilisations');
            }

            $m = $devis['montants'];
            $reservation = Reservation::create([
                'mode' => $devis['mode'],
                'user_id' => $user?->id,
                'vehicule_id' => $vehicule->id,
                'agence_depart_id' => $devis['agence_depart']['id'] ?? null,
                'agence_retour_id' => $devis['agence_retour']['id'] ?? null,
                'debut' => $debut,
                'fin' => $fin,
                'livraison' => $devis['livraison'],
                'adresse_livraison' => $devis['livraison'] ? $donnees['adresse_livraison'] : null,
                'recuperation' => $devis['recuperation'],
                'adresse_recuperation' => $devis['recuperation'] ? $donnees['adresse_recuperation'] : null,
                'avec_chauffeur' => $devis['avec_chauffeur'],
                'assurance_id' => $devis['assurance']['id'] ?? null,
                'code_promo_id' => $devis['code_promo']['id'] ?? null,
                'client_prenom' => $donnees['client_prenom'],
                'client_nom' => $donnees['client_nom'],
                'client_email' => $donnees['client_email'],
                'client_telephone' => $donnees['client_telephone'],
                'client_date_naissance' => $donnees['client_date_naissance'] ?? null,
                'permis_numero' => $donnees['permis_numero'] ?? null,
                'permis_obtenu_le' => $donnees['permis_obtenu_le'] ?? null,
                'nb_jours' => $devis['nb_jours'],
                'prix_jour' => $m['prix_jour'],
                'sous_total_location' => $m['sous_total_location'],
                'remise_duree' => $m['remise_duree'],
                'total_extras' => $m['total_extras'],
                'total_assurance' => $m['total_assurance'],
                'total_chauffeur' => $m['total_chauffeur'],
                'frais_livraison' => $m['frais_livraison'],
                'frais_retour' => $m['frais_retour'],
                'remise_promo' => $m['remise_promo'],
                'total' => $devis['total'],
                'caution' => $devis['caution'],
                'km_inclus' => $devis['km_inclus'],
                'devise' => 'XOF',
                'statut' => StatutReservation::EnAttente,
                'statut_paiement' => StatutPaiement::NonPaye,
                'expire_le' => now()->addMinutes((int) Parametre::valeur('paiement_delai_minutes', 30)),
                'notes_client' => $donnees['notes_client'] ?? null,
            ]);

            foreach ($devis['extras'] as $e) {
                $reservation->extras()->create([
                    'extra_id' => $e['id'],
                    'nom' => $e['nom'],
                    'quantite' => $e['quantite'],
                    'prix_unitaire' => $e['prix_unitaire'],
                    'total' => $e['total'],
                ]);
            }

            return $reservation;
        });

        $this->emails->envoyer($reservation, new ReservationEnregistree($reservation));

        return $reservation;
    }

    /** Conditions du conducteur (inutiles quand un chauffeur Locavia conduit). */
    public function erreursConducteur(Vehicule $vehicule, Carbon $debut, array $donnees, bool $avecChauffeur): array
    {
        if ($avecChauffeur) {
            return [];
        }
        $erreurs = [];
        $ageMin = max((int) $vehicule->age_minimum, (int) Parametre::valeur('age_minimum_conducteur', 21));

        if (empty($donnees['client_date_naissance'])) {
            $erreurs['client_date_naissance'] = 'Indiquez la date de naissance du conducteur.';
        } elseif (Carbon::parse($donnees['client_date_naissance'])->addYears($ageMin)->gt($debut)) {
            $erreurs['client_date_naissance'] = "Le conducteur doit avoir au moins {$ageMin} ans pour ce véhicule. Vous pouvez choisir l'option avec chauffeur.";
        }

        $anneesPermis = (int) $vehicule->permis_annees_min;
        if (! empty($donnees['permis_obtenu_le']) && Carbon::parse($donnees['permis_obtenu_le'])->addYears($anneesPermis)->gt($debut)) {
            $erreurs['permis_obtenu_le'] = "Ce véhicule demande au moins {$anneesPermis} ans de permis. Vous pouvez choisir l'option avec chauffeur.";
        }

        return $erreurs;
    }

    /** Libère les véhicules des réservations non payées dans le délai. Retourne le nombre annulé. */
    public function expirerImpayees(): int
    {
        $ids = Reservation::where('statut', StatutReservation::EnAttente->value)
            ->where('statut_paiement', StatutPaiement::NonPaye->value)
            ->whereNotNull('expire_le')
            ->where('expire_le', '<=', now())
            ->pluck('id');

        $annulees = 0;
        foreach ($ids as $id) {
            // Verrou : un paiement qui arrive au même instant passe avant ou après, jamais entre les deux.
            $reservation = DB::transaction(function () use ($id) {
                $r = Reservation::whereKey($id)->lockForUpdate()->first();
                if (! $r || $r->statut !== StatutReservation::EnAttente || $r->statut_paiement !== StatutPaiement::NonPaye || $r->expire_le?->isFuture()) {
                    return null;
                }
                $r->update([
                    'statut' => StatutReservation::Annulee,
                    'annulee_le' => now(),
                    'motif_annulation' => Reservation::MOTIF_EXPIRATION,
                ]);

                return $r;
            });

            if ($reservation) {
                $annulees++;
                if ($reservation->debut->isFuture()) {
                    $this->emails->envoyer($reservation, new ReservationExpiree($reservation));
                }
            }
        }

        return $annulees;
    }
}
