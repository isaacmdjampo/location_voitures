<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

// Les pages de connexion sont dans le site Vue : Laravel y renvoie les visiteurs non connectés.
Route::get('/connexion', fn () => redirect(rtrim(config('app.frontend_url'), '/').'/connexion'))->name('login');
