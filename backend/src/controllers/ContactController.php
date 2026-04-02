<?php

namespace App\Controllers;

use App\Models\Contact;

class ContactController extends BaseController
{
    private $contact;

    public function __construct()
    {
        parent::__construct();
        $this->contact = new Contact();
    }

    // POST /api/contact
    public function store()
    {
        try {
            $required = ['nom', 'email', 'message'];
            $errors = [];
            
            foreach ($required as $field) {
                if (empty($this->input[$field])) {
                    $errors[$field] = "Le champ '$field' est requis";
                }
            }

            if (!filter_var($this->input['email'] ?? '', FILTER_VALIDATE_EMAIL)) {
                $errors['email'] = 'Email invalide';
            }

            if (!empty($errors)) {
                $this->badRequest('Données invalides', 400, $errors);
            }

            $data = [
                'nom' => $this->input['nom'],
                'email' => $this->input['email'],
                'telephone' => $this->input['telephone'] ?? null,
                'sujet' => $this->input['sujet'] ?? null,
                'message' => $this->input['message'],
                'lu' => 0
            ];

            $id = $this->contact->create($data);
            $created = $this->contact->find($id);

            // TODO: Envoyer email de confirmation

            $this->created($created, 'Message reçu');
        } catch (\Exception $e) {
            $this->error('Erreur envoi message: ' . $e->getMessage(), 500);
        }
    }

    // GET /api/contact (Admin)
    public function index()
    {
        try {
            $messages = $this->contact->all();
            $this->success($messages, 'Messages récupérés', 200);
        } catch (\Exception $e) {
            $this->error('Erreur récupération messages', 500);
        }
    }
}
