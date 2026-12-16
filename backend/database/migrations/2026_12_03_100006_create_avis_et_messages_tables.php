<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Avis vérifiés : un seul par réservation terminée, publié après modération
        Schema::create('avis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('vehicule_id')->nullable()->constrained()->nullOnDelete();
            $table->string('auteur', 80);
            $table->unsignedTinyInteger('note'); // 1 à 5
            $table->text('commentaire')->nullable();
            $table->string('statut', 20)->default('en_attente')->index(); // en_attente | publie | rejete
            $table->text('reponse_agence')->nullable();
            $table->timestamps();
        });

        Schema::create('messages_contact', function (Blueprint $table) {
            $table->id();
            $table->string('nom', 120);
            $table->string('email');
            $table->string('telephone', 30)->nullable();
            $table->string('sujet', 150);
            $table->text('message');
            $table->string('statut', 20)->default('nouveau')->index(); // nouveau | lu | repondu | archive
            $table->timestamp('repondu_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages_contact');
        Schema::dropIfExists('avis');
    }
};
