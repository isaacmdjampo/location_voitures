<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Extra extends Model
{
    protected $fillable = ['code', 'nom', 'description', 'icone', 'type_tarif', 'prix', 'plafond', 'quantite_max', 'actif', 'ordre'];

    protected function casts(): array
    {
        return ['prix' => 'integer', 'plafond' => 'integer', 'quantite_max' => 'integer', 'actif' => 'boolean'];
    }

    /** Prix d'une option pour une durée et une quantité données (FCFA). */
    public function prixPour(int $jours, int $quantite = 1): int
    {
        $unitaire = $this->type_tarif === 'par_jour' ? $this->prix * $jours : $this->prix;
        if ($this->plafond !== null) {
            $unitaire = min($unitaire, $this->plafond);
        }

        return $unitaire * $quantite;
    }
}
