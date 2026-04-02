<?php

namespace App\Controllers;

use App\Models\Reservation;
use App\Models\Vehicule;

class ReservationController extends BaseController
{
    private $reservation;
    private $vehicule;

    public function __construct()
    {
        parent::__construct();
        $this->reservation = new Reservation();
        $this->vehicule = new Vehicule();
    }

    // POST /api/reservations
    public function store()
    {
        try {
            // Validation
            $required = ['vehicule_id', 'nom', 'email', 'telephone', 'lieu', 'date_debut', 'date_fin'];
            $errors = [];
            
            foreach ($required as $field) {
                if (empty($this->input[$field])) {
                    $errors[$field] = "Le champ '$field' est requis";
                }
            }

            if (!empty($errors)) {
                $this->badRequest('Données manquantes', 400, $errors);
            }

            // Validation dates
            $debut = new \DateTime($this->input['date_debut']);
            $fin = new \DateTime($this->input['date_fin']);
            
            if ($fin <= $debut) {
                $this->badRequest('La date de fin doit être après la date de début');
            }

            // Récupérer le véhicule
            $vehicule = $this->vehicule->find($this->input['vehicule_id']);
            if (!$vehicule) {
                $this->notFound('Véhicule non trouvé');
            }

            // Calculer les prix
            $options = $this->input['options'] ?? [];
            $daily_price = $this->computePrice($vehicule['prix'], $options);
            $days = intval($fin->diff($debut)->format('%d'));
            $total_price = $this->computeTotal($daily_price, $days);

            // Créer la réservation
            $data = [
                'vehicule_id' => $this->input['vehicule_id'],
                'nom' => $this->input['nom'],
                'email' => $this->input['email'],
                'telephone' => $this->input['telephone'],
                'lieu' => $this->input['lieu'],
                'date_debut' => $this->input['date_debut'],
                'date_fin' => $this->input['date_fin'],
                'message' => $this->input['message'] ?? '',
                'options' => json_encode($options),
                'prix_journalier' => $daily_price,
                'prix_total' => $total_price,
                'status' => 'En attente'
            ];

            $id = $this->reservation->create($data);
            $created = $this->reservation->find($id);

            // TODO: Envoyer email

            $this->created($created, 'Réservation créée');
        } catch (\Exception $e) {
            $this->error('Erreur création réservation: ' . $e->getMessage(), 500);
        }
    }

    // GET /api/reservations (Admin)
    public function index()
    {
        try {
            $reservations = $this->reservation->all();
            $this->success($reservations, 'Réservations récupérées', 200);
        } catch (\Exception $e) {
            $this->error('Erreur récupération réservations', 500);
        }
    }

    private function computePrice($base_price, $options = [])
    {
        $price = $base_price;
        if ($options['gps'] ?? false) $price += 5;
        if ($options['siegeEnfant'] ?? false) $price += 3;
        if ($options['climatisation'] ?? false) $price += 4;
        if (($options['carburant'] ?? '') === 'electrique') $price += 5;
        elseif (in_array($options['carburant'] ?? '', ['essence', 'gazoil'])) $price += 2;
        if ($options['siegesSupplementaires'] ?? 0 > 0) {
            $price += $options['siegesSupplementaires'] * 3;
        }
        return round($price);
    }

    private function computeTotal($daily_price, $days)
    {
        if ($days >= 30) {
            return round($daily_price * 30 * 0.8);  // 20% off
        } elseif ($days >= 7) {
            return round($daily_price * 7 * 0.9);   // 10% off
        }
        return round($daily_price * $days);
    }
}
