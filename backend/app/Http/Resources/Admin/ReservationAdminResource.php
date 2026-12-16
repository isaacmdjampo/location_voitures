<?php

namespace App\Http\Resources\Admin;

use App\Enums\MethodePaiement;
use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use App\Http\Resources\ReservationResource;
use App\Services\AnnulationService;
use Illuminate\Http\Request;

/** Réservation vue par l'agence : tout ce que voit le client, plus le suivi interne et les gestes possibles. */
class ReservationAdminResource extends ReservationResource
{
    public function toArray(Request $request): array
    {
        $r = $this->resource;
        $paye = $r->statut_paiement === StatutPaiement::Paye;
        $estAujourdhui = ! $r->debut->copy()->startOfDay()->isFuture();

        return array_merge(parent::toArray($request), [
            'id' => $r->id,
            'compte' => $this->whenLoaded('user', fn () => $r->user ? ['id' => $r->user->id, 'nom' => trim("{$r->user->prenom} {$r->user->nom}"), 'email' => $r->user->email] : null),
            'conducteur' => [
                'prenom' => $r->client_prenom,
                'nom' => $r->client_nom,
                'email' => $r->client_email,
                'telephone' => $r->client_telephone,
                'date_naissance' => $r->client_date_naissance?->toDateString(),
                'permis_numero' => $r->permis_numero,
                'permis_obtenu_le' => $r->permis_obtenu_le?->toDateString(),
            ],
            'vehicule_admin' => $this->whenLoaded('vehicule', fn () => [
                'immatriculation' => $r->vehicule->immatriculation,
                'kilometrage' => $r->vehicule->kilometrage,
                'statut' => $r->vehicule->statut,
            ]),
            'code_promo' => $this->whenLoaded('codePromo', fn () => $r->codePromo?->code),
            'notes_client' => $r->notes_client,
            'notes_internes' => $r->notes_internes,
            'expire_le' => $r->expire_le?->toIso8601String(),
            'confirmee_le' => $r->confirmee_le?->toIso8601String(),
            'prise_en_charge_le' => $r->prise_en_charge_le?->toIso8601String(),
            'restituee_le' => $r->restituee_le?->toIso8601String(),
            'etat_des_lieux' => [
                'km_depart' => $r->km_depart,
                'km_retour' => $r->km_retour,
                'km_parcourus' => $r->km_depart !== null && $r->km_retour !== null ? $r->km_retour - $r->km_depart : null,
                'carburant_depart' => $r->carburant_depart,
                'carburant_retour' => $r->carburant_retour,
                'remarques_depart' => $r->remarques_depart,
                'remarques_retour' => $r->remarques_retour,
            ],
            // Retard : la location aurait dû se terminer, ou le client n'est pas venu chercher la voiture.
            'en_retard' => ($r->statut === StatutReservation::EnCours && $r->fin->isPast())
                || ($r->statut === StatutReservation::Confirmee && $r->debut->copy()->addHour()->isPast()),
            // Tous les paiements, y compris refusés : utile pour aider un client au téléphone.
            'historique_paiements' => $this->whenLoaded('paiements', fn () => $r->paiements->sortByDesc('created_at')->values()->map(fn ($p) => [
                'reference' => $p->reference,
                'methode_libelle' => MethodePaiement::libelleDe($p->methode),
                'fournisseur' => $p->fournisseur,
                'montant' => $p->montant,
                'statut' => $p->statut,
                'motif' => $p->donnees['motif'] ?? null,
                'rembourse' => $p->donnees['rembourse'] ?? null,
                'le' => ($p->paye_le ?? $p->created_at)?->toIso8601String(),
            ])),
            'actions' => [
                'encaisser' => $r->estPayable(),
                'demarrer' => $r->statut === StatutReservation::Confirmee && $paye && $estAujourdhui,
                'terminer' => $r->statut === StatutReservation::EnCours,
                'annuler' => app(AnnulationService::class)->conditions($r, true)['possible'],
            ],
        ]);
    }
}
