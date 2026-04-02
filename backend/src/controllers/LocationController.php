<?php

namespace App\Controllers;

use App\Models\Location;
use App\Models\Vehicule;

class LocationController extends BaseController
{
    private $location;
    private $vehicule;

    public function __construct()
    {
        parent::__construct();
        $this->location = new Location();
        $this->vehicule = new Vehicule();
    }

    // POST /api/louer
    public function store()
    {
        try {
            $required = ['vehicule_id', 'nom', 'email', 'telephone', 'adresse', 'date_debut', 'date_fin'];
            $errors = [];
            
            foreach ($required as $field) {
                if (empty($this->input[$field])) {
                    $errors[$field] = "Le champ '$field' est requis";
                }
            }

            if (!empty($errors)) {
                $this->badRequest('Données manquantes', 400, $errors);
            }

            $debut = new \DateTime($this->input['date_debut']);
            $fin = new \DateTime($this->input['date_fin']);
            
            if ($fin <= $debut) {
                $this->badRequest('La date de fin doit être après la date de début');
            }

            $vehicule = $this->vehicule->find($this->input['vehicule_id']);
            if (!$vehicule) {
                $this->notFound('Véhicule non trouvé');
            }

            $options = $this->input['options'] ?? [];
            $daily_price = $this->computePrice($vehicule['prix'], $options);
            $days = intval($fin->diff($debut)->format('%d'));
            $total_price = $this->computeTotal($daily_price, $days);

            $data = [
                'vehicule_id' => $this->input['vehicule_id'],
                'nom' => $this->input['nom'],
                'email' => $this->input['email'],
                'telephone' => $this->input['telephone'],
                'adresse' => $this->input['adresse'],
                'date_debut' => $this->input['date_debut'],
                'date_fin' => $this->input['date_fin'],
                'message' => $this->input['message'] ?? '',
                'options' => json_encode($options),
                'prix_journalier' => $daily_price,
                'prix_total' => $total_price,
                'status' => 'En attente'
            ];

            $id = $this->location->create($data);
            $created = $this->location->find($id);

            $this->created($created, 'Location créée');
        } catch (\Exception $e) {
            $this->error('Erreur création location: ' . $e->getMessage(), 500);
        }
    }

    // GET /api/louer (Admin)
    public function index()
    {
        try {
            $locations = $this->location->all();
            $this->success($locations, 'Locations récupérées', 200);
        } catch (\Exception $e) {
            $this->error('Erreur récupération locations', 500);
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
            return round($daily_price * 30 * 0.8);
        } elseif ($days >= 7) {
            return round($daily_price * 7 * 0.9);
        }
        return round($daily_price * $days);
    }
}
