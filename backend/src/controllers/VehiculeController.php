<?php

namespace App\Controllers;

use App\Models\Vehicule;

class VehiculeController extends BaseController
{
    private $vehicule;

    public function __construct()
    {
        parent::__construct();
        $this->vehicule = new Vehicule();
    }

    // GET /api/vehicules
    public function index()
    {
        try {
            $vehicules = $this->vehicule->all();
            $this->success($vehicules, 'Véhicules récupérés', 200);
        } catch (\Exception $e) {
            $this->error('Erreur lors de la récupération des véhicules', 500);
        }
    }

    // GET /api/vehicules/:id
    public function show($id)
    {
        try {
            $vehicule = $this->vehicule->find($id);
            
            if (!$vehicule) {
                $this->notFound('Véhicule non trouvé');
            }
            
            $this->success($vehicule, 'Véhicule trouvé', 200);
        } catch (\Exception $e) {
            $this->error('Erreur lors de la récupération du véhicule', 500);
        }
    }

    // POST /api/vehicules (Admin)
    public function store()
    {
        try {
            // Validation
            $required = ['nom', 'marque', 'prix'];
            foreach ($required as $field) {
                if (empty($this->input[$field])) {
                    $this->badRequest("Le champ '$field' est requis");
                }
            }

            $id = $this->vehicule->create($this->input);
            $created = $this->vehicule->find($id);
            
            $this->created($created, 'Véhicule créé');
        } catch (\Exception $e) {
            $this->error('Erreur création véhicule: ' . $e->getMessage(), 500);
        }
    }

    // PUT /api/vehicules/:id (Admin)
    public function update($id)
    {
        try {
            $this->vehicule->update($id, $this->input);
            $updated = $this->vehicule->find($id);
            
            $this->success($updated, 'Véhicule mis à jour', 200);
        } catch (\Exception $e) {
            $this->error('Erreur mise à jour véhicule', 500);
        }
    }

    // DELETE /api/vehicules/:id (Admin)
    public function delete($id)
    {
        try {
            $this->vehicule->delete($id);
            $this->success(null, 'Véhicule supprimé', 200);
        } catch (\Exception $e) {
            $this->error('Erreur suppression véhicule', 500);
        }
    }
}
