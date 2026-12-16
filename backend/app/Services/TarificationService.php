<?php

namespace App\Services;

use App\Enums\ModeReservation;
use App\Models\Agence;
use App\Models\Assurance;
use App\Models\CodePromo;
use App\Models\Extra;
use App\Models\Parametre;
use App\Models\RemiseDuree;
use App\Models\Vehicule;
use Illuminate\Support\Carbon;

/**
 * Calcul du devis d'une location (montants entiers en FCFA).
 *
 * Le serveur recalcule TOUJOURS le prix : aucun montant envoyé par le navigateur n'est utilisé.
 *
 *   location        = prix_jour × jours
 *   − remise durée  (meilleur palier atteint, sur la location)
 *   + options       (par jour ou forfait, avec plafond)
 *   + protection    (prix_jour × jours)
 *   + chauffeur     (tarif de la gamme × jours)
 *   + livraison / récupération à une adresse, ou retour dans une autre agence
 *   − code promo    (sur la location après remise durée)
 *   = total ; la caution est indiquée à part (bloquée, non encaissée).
 */
class TarificationService
{
    public function __construct(private DisponibiliteService $disponibilite) {}

    /** Nombre de jours facturés : tranches de 24 h entamées, avec une tolérance de retard. */
    public function nbJours(Carbon $debut, Carbon $fin): int
    {
        $minutes = (int) $debut->diffInMinutes($fin, true);
        $tolerance = (int) Parametre::valeur('tolerance_retour_minutes', 59);

        return max(1, (int) ceil(max(0, $minutes - $tolerance) / 1440));
    }

    /**
     * @param  array{mode?: ?string, agence_retour_id?: ?int, livraison?: bool, adresse_livraison?: ?string,
     *               recuperation?: bool, adresse_recuperation?: ?string, avec_chauffeur?: bool,
     *               assurance?: ?string, extras?: array<int, array{code: string, quantite?: int}>, code_promo?: ?string}  $options
     */
    public function devis(Vehicule $vehicule, Carbon $debut, Carbon $fin, array $options = [], ?int $saufReservationId = null): array
    {
        $vehicule->loadMissing(['categorie', 'agence']);
        $erreurs = $this->disponibilite->erreursPeriode($debut, $fin);
        $mode = $this->disponibilite->modePour($debut);

        // Mode demandé par le parcours (« Louer aujourd'hui » ou « Réserver ») : il doit correspondre aux dates.
        $modeDemande = ModeReservation::tryFrom($options['mode'] ?? '');
        if ($modeDemande === ModeReservation::Location && $mode !== ModeReservation::Location) {
            $erreurs['debut'] ??= "La location immédiate concerne un départ aujourd'hui. Pour une autre date, choisissez « Réserver ».";
        }

        if (! $vehicule->actif || $vehicule->statut?->value !== 'disponible') {
            $erreurs['vehicule'] = "Ce véhicule n'est pas proposé à la location pour le moment.";
        }

        $jours = $this->nbJours($debut, $fin);
        $agenceDepart = $vehicule->agence;
        $agenceRetour = ! empty($options['agence_retour_id'])
            ? Agence::actives()->find($options['agence_retour_id'])
            : $agenceDepart;
        if (! $agenceRetour) {
            $erreurs['agence_retour_id'] = "Cette agence de retour n'est pas disponible.";
            $agenceRetour = $agenceDepart;
        }

        // --- Location et remise selon la durée -------------------------------------------
        $sousTotal = $vehicule->prix_jour * $jours;
        $palier = RemiseDuree::where('jours_min', '<=', $jours)->orderByDesc('jours_min')->first();
        $remiseDuree = $palier ? intdiv($sousTotal * $palier->pourcentage, 100) : 0;
        $prochainPalier = RemiseDuree::where('jours_min', '>', $jours)->orderBy('jours_min')->first();

        // --- Remise et retour du véhicule ------------------------------------------------
        $livraison = (bool) ($options['livraison'] ?? false);
        $recuperation = (bool) ($options['recuperation'] ?? false);
        $fraisLivraison = 0;
        $fraisRetour = 0;

        if ($livraison) {
            if (! $agenceDepart?->livraison_possible) {
                $erreurs['livraison'] = "La livraison à domicile n'est pas proposée pour ce véhicule.";
            } else {
                $fraisLivraison = (int) Parametre::valeur('frais_livraison', 0);
                $delai = (int) Parametre::valeur('livraison_delai_min_minutes', 120);
                if (! isset($erreurs['debut']) && $debut->lt(now()->addMinutes($delai)->subMinute())) {
                    $erreurs['debut'] = "Pour une livraison, prévoyez au moins {$delai} minutes avant la remise du véhicule.";
                }
            }
        } elseif ($agenceDepart && ! isset($erreurs['debut']) && ! $agenceDepart->estOuverteA($debut)) {
            $erreurs['debut'] = $this->messageFermee($agenceDepart, $debut, 'départ');
        }

        if ($recuperation) {
            $fraisRetour = (int) Parametre::valeur('frais_recuperation', 0);
        } else {
            if ($agenceRetour && $agenceRetour->id !== $agenceDepart?->id) {
                $fraisRetour = $agenceRetour->frais_retour_autre_agence;
            }
            if ($agenceRetour && ! isset($erreurs['fin']) && ! $agenceRetour->estOuverteA($fin)) {
                $erreurs['fin'] = $this->messageFermee($agenceRetour, $fin, 'retour');
            }
        }

        // --- Chauffeur ---------------------------------------------------------------------
        $avecChauffeur = (bool) ($options['avec_chauffeur'] ?? false);
        $totalChauffeur = 0;
        if ($avecChauffeur) {
            if (! $vehicule->chauffeur_disponible) {
                $erreurs['avec_chauffeur'] = "Ce véhicule n'est pas proposé avec chauffeur.";
            } else {
                $totalChauffeur = ($vehicule->categorie?->prix_chauffeur_jour ?? 0) * $jours;
            }
        }

        // --- Protection ---------------------------------------------------------------------
        $assurance = ! empty($options['assurance'])
            ? Assurance::where('actif', true)->where('code', $options['assurance'])->first()
            : Assurance::where('actif', true)->orderBy('prix_jour')->orderBy('ordre')->first(); // formule de base incluse
        if (! empty($options['assurance']) && ! $assurance) {
            $erreurs['assurance'] = "Cette formule de protection n'existe pas.";
        }
        $totalAssurance = $assurance ? $assurance->prix_jour * $jours : 0;

        // --- Options --------------------------------------------------------------------------
        $lignesExtras = [];
        $demandes = collect($options['extras'] ?? [])
            ->filter(fn ($e) => ! empty($e['code']) && (int) ($e['quantite'] ?? 1) > 0)
            ->keyBy('code');
        if ($demandes->isNotEmpty()) {
            $catalogue = Extra::where('actif', true)->whereIn('code', $demandes->keys())->get()->keyBy('code');
            foreach ($demandes as $code => $demande) {
                $extra = $catalogue->get($code);
                if (! $extra) {
                    $erreurs['extras'] = "L'option « {$code} » n'est pas disponible.";

                    continue;
                }
                $quantite = (int) ($demande['quantite'] ?? 1);
                if ($quantite > $extra->quantite_max) {
                    $erreurs['extras'] = "« {$extra->nom} » : {$extra->quantite_max} maximum.";
                    $quantite = $extra->quantite_max;
                }
                $total = $extra->prixPour($jours, $quantite);
                $lignesExtras[] = [
                    'id' => $extra->id,
                    'code' => $extra->code,
                    'nom' => $extra->nom,
                    'quantite' => $quantite,
                    'prix_unitaire' => intdiv($total, $quantite),
                    'total' => $total,
                ];
            }
        }
        $totalExtras = array_sum(array_column($lignesExtras, 'total'));

        // --- Code promo -----------------------------------------------------------------------
        $avantPromo = $sousTotal - $remiseDuree + $totalExtras + $totalAssurance + $totalChauffeur + $fraisLivraison + $fraisRetour;
        $remisePromo = 0;
        $promo = null;
        if (! empty($options['code_promo'])) {
            $code = mb_strtoupper(trim($options['code_promo']));
            $promo = CodePromo::where('code', $code)->first();
            if (! $promo || ! $promo->actif) {
                $erreurs['code_promo'] = "Ce code promo n'existe pas.";
                $promo = null;
            } elseif (! $promo->estValide($avantPromo)) {
                $erreurs['code_promo'] = $avantPromo < $promo->montant_min
                    ? 'Ce code est valable dès '.number_format($promo->montant_min, 0, ',', ' ').' FCFA de location.'
                    : "Ce code promo a expiré ou n'est plus disponible.";
                $promo = null;
            } else {
                $remisePromo = $promo->remisePour($sousTotal - $remiseDuree);
            }
        }

        $totalFinal = $avantPromo - $remisePromo;

        // --- Disponibilité (seulement si la période est valable) ---------------------------------
        $disponible = empty($erreurs['debut']) && empty($erreurs['fin']) && empty($erreurs['vehicule'])
            && $this->disponibilite->estLibre($vehicule, $debut, $fin, $saufReservationId);
        if (! $disponible && empty($erreurs['debut']) && empty($erreurs['fin']) && empty($erreurs['vehicule'])) {
            $erreurs['vehicule'] = "Ce véhicule est déjà loué sur ces dates. Essayez d'autres dates ou un modèle similaire.";
        }

        return [
            'vehicule' => ['id' => $vehicule->id, 'slug' => $vehicule->slug, 'nom' => $vehicule->nom],
            'mode' => $mode->value,
            'mode_libelle' => $mode->libelle(),
            'debut' => $debut->toIso8601String(),
            'fin' => $fin->toIso8601String(),
            'nb_jours' => $jours,
            'agence_depart' => $agenceDepart ? ['id' => $agenceDepart->id, 'nom' => $agenceDepart->nom] : null,
            'agence_retour' => $agenceRetour ? ['id' => $agenceRetour->id, 'nom' => $agenceRetour->nom] : null,
            'avec_chauffeur' => $avecChauffeur && $totalChauffeur > 0,
            'livraison' => $livraison,
            'recuperation' => $recuperation,
            'assurance' => $assurance ? [
                'id' => $assurance->id, 'code' => $assurance->code, 'nom' => $assurance->nom,
                'prix_jour' => $assurance->prix_jour, 'franchise' => $assurance->franchise,
            ] : null,
            'extras' => $lignesExtras,
            'code_promo' => $promo ? ['id' => $promo->id, 'code' => $promo->code, 'description' => $promo->description] : null,
            'montants' => [
                'prix_jour' => $vehicule->prix_jour,
                'sous_total_location' => $sousTotal,
                'remise_duree' => $remiseDuree,
                'remise_duree_pourcentage' => $palier?->pourcentage ?? 0,
                'total_extras' => $totalExtras,
                'total_assurance' => $totalAssurance,
                'total_chauffeur' => $totalChauffeur,
                'frais_livraison' => $fraisLivraison,
                'frais_retour' => $fraisRetour,
                'remise_promo' => $remisePromo,
            ],
            'lignes' => $this->lignes($jours, $vehicule->prix_jour, $sousTotal, $palier, $remiseDuree, $lignesExtras, $assurance, $totalAssurance, $totalChauffeur, $fraisLivraison, $fraisRetour, $recuperation, $promo, $remisePromo),
            'total' => $totalFinal,
            'economies' => $remiseDuree + $remisePromo,
            'caution' => $vehicule->caution,
            'km_inclus' => $vehicule->km_inclus_jour ? $vehicule->km_inclus_jour * $jours : null,
            'devise' => 'XOF',
            // Petit coup de pouce : « Ajoutez 1 jour et économisez 10 % ».
            'prochaine_remise' => $prochainPalier ? [
                'jours_min' => $prochainPalier->jours_min,
                'jours_manquants' => $prochainPalier->jours_min - $jours,
                'pourcentage' => $prochainPalier->pourcentage,
            ] : null,
            'disponible' => $disponible,
            'erreurs' => $erreurs,
        ];
    }

    /** Lignes lisibles du récapitulatif (l'ordre est celui affiché au client). */
    private function lignes(int $jours, int $prixJour, int $sousTotal, ?RemiseDuree $palier, int $remiseDuree, array $extras, ?Assurance $assurance, int $totalAssurance, int $totalChauffeur, int $fraisLivraison, int $fraisRetour, bool $recuperation, ?CodePromo $promo, int $remisePromo): array
    {
        $j = $jours > 1 ? "{$jours} jours" : '1 jour';
        $f = fn (int $n) => number_format($n, 0, ',', ' ');
        $lignes = [['code' => 'location', 'libelle' => "Location {$j} × {$f($prixJour)} FCFA", 'montant' => $sousTotal]];

        if ($remiseDuree > 0) {
            $lignes[] = ['code' => 'remise_duree', 'libelle' => "Remise {$palier->libelle} (−{$palier->pourcentage} %)", 'montant' => -$remiseDuree];
        }
        foreach ($extras as $e) {
            $lignes[] = ['code' => 'extra_'.$e['code'], 'libelle' => $e['quantite'] > 1 ? "{$e['nom']} × {$e['quantite']}" : $e['nom'], 'montant' => $e['total']];
        }
        if ($assurance) {
            $lignes[] = ['code' => 'assurance', 'libelle' => "Protection {$assurance->nom}".($totalAssurance === 0 ? ' (incluse)' : ''), 'montant' => $totalAssurance];
        }
        if ($totalChauffeur > 0) {
            $lignes[] = ['code' => 'chauffeur', 'libelle' => "Chauffeur {$j}", 'montant' => $totalChauffeur];
        }
        if ($fraisLivraison > 0) {
            $lignes[] = ['code' => 'livraison', 'libelle' => 'Livraison à votre adresse', 'montant' => $fraisLivraison];
        }
        if ($fraisRetour > 0) {
            $lignes[] = ['code' => 'retour', 'libelle' => $recuperation ? 'Récupération à votre adresse' : 'Retour dans une autre agence', 'montant' => $fraisRetour];
        }
        if ($remisePromo > 0) {
            $lignes[] = ['code' => 'promo', 'libelle' => "Code {$promo->code}", 'montant' => -$remisePromo];
        }

        return $lignes;
    }

    private function messageFermee(Agence $agence, Carbon $moment, string $quoi): string
    {
        $plage = $agence->horairesDu($moment);

        return $plage
            ? "L'agence {$agence->nom} est ouverte de {$plage[0]} à {$plage[1]} ce jour-là : choisissez une heure de {$quoi} dans ce créneau."
            : "L'agence {$agence->nom} est fermée ce jour-là : choisissez un autre jour de {$quoi}.";
    }
}
