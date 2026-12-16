<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('categorie_id')->constrained('categories')->restrictOnDelete();
            $table->foreignId('agence_id')->nullable()->constrained('agences')->nullOnDelete(); // agence de rattachement
            $table->string('marque', 60);
            $table->string('modele', 80);
            $table->string('slug', 160)->unique();
            $table->unsignedSmallInteger('annee');
            $table->string('immatriculation', 20)->nullable()->unique();
            $table->string('couleur', 40)->nullable();
            $table->string('carburant', 20);      // essence | diesel | hybride | electrique
            $table->string('transmission', 20);   // automatique | manuelle
            $table->unsignedTinyInteger('places');
            $table->unsignedTinyInteger('portes')->default(5);
            $table->unsignedSmallInteger('coffre_litres')->nullable();
            $table->unsignedSmallInteger('puissance_ch')->nullable();
            $table->string('consommation', 30)->nullable();
            $table->unsignedSmallInteger('autonomie_km')->nullable();
            $table->unsignedInteger('kilometrage')->default(0);
            $table->text('description')->nullable();
            $table->unsignedInteger('prix_jour');                 // FCFA
            $table->unsignedInteger('caution');                   // FCFA, bloquée à la prise en charge
            $table->unsignedSmallInteger('km_inclus_jour')->nullable(); // null = kilométrage illimité
            $table->unsignedTinyInteger('age_minimum')->default(21);
            $table->unsignedTinyInteger('permis_annees_min')->default(2);
            $table->boolean('chauffeur_disponible')->default(true);
            $table->string('statut', 20)->default('disponible')->index(); // disponible | maintenance | hors_service
            $table->boolean('mise_en_avant')->default(false);
            $table->boolean('actif')->default(true)->index();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['categorie_id', 'actif']);
            $table->index('prix_jour');
        });

        Schema::create('vehicule_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicule_id')->constrained()->cascadeOnDelete();
            $table->string('chemin'); // chemin dans storage/app/public ou URL externe
            $table->string('alt')->nullable();
            $table->unsignedSmallInteger('ordre')->default(0);
            $table->boolean('principale')->default(false);
            $table->timestamps();
        });

        Schema::create('equipements', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 80);
            $table->string('slug', 100)->unique();
            $table->string('icone', 40)->nullable();
            $table->timestamps();
        });

        Schema::create('equipement_vehicule', function (Blueprint $table) {
            $table->foreignId('equipement_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicule_id')->constrained()->cascadeOnDelete();
            $table->primary(['equipement_id', 'vehicule_id']);
        });

        // Périodes où un véhicule est bloqué hors réservation (entretien, réparation…)
        Schema::create('vehicule_blocages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicule_id')->constrained()->cascadeOnDelete();
            $table->dateTime('debut');
            $table->dateTime('fin');
            $table->string('motif')->nullable();
            $table->timestamps();
            $table->index(['vehicule_id', 'debut', 'fin']);
        });

        Schema::create('favoris', function (Blueprint $table) {
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicule_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();
            $table->primary(['user_id', 'vehicule_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favoris');
        Schema::dropIfExists('vehicule_blocages');
        Schema::dropIfExists('equipement_vehicule');
        Schema::dropIfExists('equipements');
        Schema::dropIfExists('vehicule_photos');
        Schema::dropIfExists('vehicules');
    }
};
