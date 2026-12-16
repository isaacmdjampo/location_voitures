<?php

namespace App\Models;

use App\Enums\ModeReservation;
use App\Enums\StatutPaiement;
use App\Enums\StatutReservation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class Reservation extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'mode', 'user_id', 'vehicule_id', 'agence_depart_id', 'agence_retour_id', 'debut', 'fin',
        'livraison', 'adresse_livraison', 'recuperation', 'adresse_recuperation', 'avec_chauffeur',
        'assurance_id', 'code_promo_id',
        'client_prenom', 'client_nom', 'client_email', 'client_telephone', 'client_date_naissance', 'permis_numero',
        'nb_jours', 'prix_jour', 'sous_total_location', 'remise_duree', 'total_extras', 'total_assurance',
        'total_chauffeur', 'frais_livraison', 'frais_retour', 'remise_promo', 'total', 'caution', 'devise',
        'statut', 'statut_paiement', 'notes_client', 'notes_internes', 'motif_annulation',
        'confirmee_le', 'annulee_le', 'prise_en_charge_le', 'restituee_le',
    ];

    // Le jeton permet de gérer une réservation sans compte : il ne sort jamais dans les listes.
    protected $hidden = ['token_acces'];

    protected function casts(): array
    {
        return [
            'mode' => ModeReservation::class,
            'statut' => StatutReservation::class,
            'statut_paiement' => StatutPaiement::class,
            'debut' => 'datetime',
            'fin' => 'datetime',
            'client_date_naissance' => 'date',
            'livraison' => 'boolean',
            'recuperation' => 'boolean',
            'avec_chauffeur' => 'boolean',
            'confirmee_le' => 'datetime',
            'annulee_le' => 'datetime',
            'prise_en_charge_le' => 'datetime',
            'restituee_le' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $reservation) {
            $reservation->reference ??= static::nouvelleReference();
            $reservation->token_acces ??= Str::random(64);
        });
    }

    /** Référence lisible au téléphone : sans 0/O ni 1/I. */
    public static function nouvelleReference(): string
    {
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        do {
            $code = '';
            for ($i = 0; $i < 6; $i++) {
                $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $reference = "LCV-{$code}";
        } while (static::withTrashed()->where('reference', $reference)->exists());

        return $reference;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function vehicule(): BelongsTo
    {
        return $this->belongsTo(Vehicule::class)->withTrashed();
    }

    public function agenceDepart(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'agence_depart_id');
    }

    public function agenceRetour(): BelongsTo
    {
        return $this->belongsTo(Agence::class, 'agence_retour_id');
    }

    public function assurance(): BelongsTo
    {
        return $this->belongsTo(Assurance::class);
    }

    public function codePromo(): BelongsTo
    {
        return $this->belongsTo(CodePromo::class);
    }

    public function extras(): HasMany
    {
        return $this->hasMany(ReservationExtra::class);
    }

    public function paiements(): HasMany
    {
        return $this->hasMany(Paiement::class);
    }

    public function avis(): HasOne
    {
        return $this->hasOne(Avis::class);
    }
}
