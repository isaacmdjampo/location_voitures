<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ParametreSeeder::class,
            AgenceSeeder::class,
            CatalogueSeeder::class,
            TarificationSeeder::class,
            DemoSeeder::class,
        ]);

        // Activité fictive pour le tableau de bord : en local seulement (jamais en test ni en production).
        if (app()->environment('local')) {
            $this->call(ActiviteDemoSeeder::class);
        }
    }
}
