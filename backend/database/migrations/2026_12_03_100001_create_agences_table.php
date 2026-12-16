<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agences', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120);
            $table->string('slug', 140)->unique();
            $table->string('type', 20)->default('agence'); // agence | aeroport | point_relais
            $table->string('adresse');
            $table->string('commune', 80)->nullable();
            $table->string('ville', 80)->default('Abidjan');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('telephone', 30)->nullable();
            $table->string('whatsapp', 30)->nullable();
            $table->string('email')->nullable();
            $table->json('horaires')->nullable(); // {"lundi":"08:00-19:00", ...}
            $table->boolean('ouverte_24h')->default(false);
            $table->boolean('livraison_possible')->default(true);
            $table->unsignedInteger('frais_retour_autre_agence')->default(0); // FCFA
            $table->boolean('actif')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agences');
    }
};
