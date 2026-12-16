<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MessageContact extends Model
{
    protected $table = 'messages_contact';

    protected $fillable = ['nom', 'email', 'telephone', 'sujet', 'message', 'statut', 'repondu_le'];

    protected function casts(): array
    {
        return ['repondu_le' => 'datetime'];
    }
}
