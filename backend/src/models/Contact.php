<?php

namespace App\Models;

class Contact extends Model
{
    protected $table = 'contact';
    protected $fillable = [
        'nom', 'email', 'telephone', 'sujet', 'message', 'lu'
    ];
}
