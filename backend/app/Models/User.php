<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    // « role » n'est volontairement pas assignable en masse : un client ne peut pas se déclarer admin.
    protected $fillable = [
        'prenom', 'nom', 'email', 'telephone', 'password',
        'date_naissance', 'permis_numero', 'permis_obtenu_le', 'langue', 'devise',
    ];

    protected $hidden = ['password', 'remember_token'];

    // Valeurs par défaut aussi en mémoire (la base les applique, mais le modèle juste créé ne les connaît pas)
    protected $attributes = ['role' => 'client', 'langue' => 'fr', 'devise' => 'XOF'];

    protected $appends = ['nom_complet'];

    protected function casts(): array
    {
        return [
            'role' => Role::class,
            'email_verified_at' => 'datetime',
            'date_naissance' => 'date',
            'permis_obtenu_le' => 'date',
            'password' => 'hashed',
        ];
    }

    protected function nomComplet(): Attribute
    {
        return Attribute::get(fn () => trim("{$this->prenom} {$this->nom}"));
    }

    public function estAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    /**
     * Rattache au compte les réservations faites sans compte avec la même adresse e-mail.
     * Seulement si l'adresse est confirmée : sinon n'importe qui pourrait s'inscrire avec
     * l'e-mail d'un autre et voir ses réservations.
     */
    public function rattacherReservations(): int
    {
        if (! $this->hasVerifiedEmail()) {
            return 0;
        }

        return Reservation::whereNull('user_id')->where('client_email', $this->email)->update(['user_id' => $this->id]);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function avis(): HasMany
    {
        return $this->hasMany(Avis::class);
    }

    public function favoris(): BelongsToMany
    {
        return $this->belongsToMany(Vehicule::class, 'favoris')->withPivot('created_at');
    }
}
