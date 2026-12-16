<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Options louables : GPS, siège bébé, conducteur additionnel, Wi-Fi…
        Schema::create('extras', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('nom', 100);
            $table->string('description')->nullable();
            $table->string('icone', 40)->nullable();
            $table->string('type_tarif', 20)->default('par_jour'); // par_jour | forfait
            $table->unsignedInteger('prix');                       // FCFA
            $table->unsignedInteger('plafond')->nullable();        // FCFA max par location (options par jour)
            $table->unsignedTinyInteger('quantite_max')->default(1);
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        // Formules de protection
        Schema::create('assurances', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('nom', 100);
            $table->string('description')->nullable();
            $table->unsignedInteger('prix_jour');  // FCFA
            $table->unsignedInteger('franchise');  // FCFA restant à la charge du client en cas de sinistre
            $table->json('couvertures')->nullable();
            $table->boolean('recommandee')->default(false);
            $table->boolean('actif')->default(true);
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->timestamps();
        });

        // Remise automatique selon la durée (ex. 7 jours → -10 %, 30 jours → -25 %)
        Schema::create('remises_duree', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('jours_min')->unique();
            $table->unsignedTinyInteger('pourcentage');
            $table->string('libelle', 60);
            $table->timestamps();
        });

        Schema::create('codes_promo', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('description')->nullable();
            $table->string('type', 20);                 // pourcentage | montant
            $table->unsignedInteger('valeur');          // % ou FCFA
            $table->unsignedInteger('montant_min')->default(0);
            $table->dateTime('debut')->nullable();
            $table->dateTime('fin')->nullable();
            $table->unsignedInteger('utilisations_max')->nullable();
            $table->unsignedInteger('utilisations')->default(0);
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        // Réglages modifiables depuis l'admin (frais de livraison, délai d'annulation gratuite…)
        Schema::create('parametres', function (Blueprint $table) {
            $table->id();
            $table->string('cle', 80)->unique();
            $table->text('valeur')->nullable();
            $table->string('type', 20)->default('string'); // string | int | bool | json
            $table->string('libelle')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parametres');
        Schema::dropIfExists('codes_promo');
        Schema::dropIfExists('remises_duree');
        Schema::dropIfExists('assurances');
        Schema::dropIfExists('extras');
    }
};
