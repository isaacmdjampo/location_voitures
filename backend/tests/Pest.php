<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

/*
| Tous les tests « Feature » repartent d'une base de test propre (locavia_test),
| remplie avec les mêmes données de départ que l'application.
*/
pest()->extend(Tests\TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(fn () => $this->seed())
    ->in('Feature');
