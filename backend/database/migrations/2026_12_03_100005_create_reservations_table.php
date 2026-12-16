<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 20)->unique();       // ex. LCV-7K3M9Q
            $table->string('mode', 20);                      // reservation (date future) | location (départ aujourd'hui)
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // null = réservation sans compte
            $table->foreignId('vehicule_id')->constrained()->restrictOnDelete();
            $table->foreignId('agence_depart_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->foreignId('agence_retour_id')->nullable()->constrained('agences')->nullOnDelete();
            $table->dateTime('debut');
            $table->dateTime('fin');

            // Livraison / récupération à une adresse
            $table->boolean('livraison')->default(false);
            $table->string('adresse_livraison')->nullable();
            $table->boolean('recuperation')->default(false);
            $table->string('adresse_recuperation')->nullable();

            $table->boolean('avec_chauffeur')->default(false);
            $table->foreignId('assurance_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('code_promo_id')->nullable()->constrained('codes_promo')->nullOnDelete();

            // Conducteur principal (copié même avec un compte : la réservation reste lisible si le profil change)
            $table->string('client_prenom', 80);
            $table->string('client_nom', 80);
            $table->string('client_email');
            $table->string('client_telephone', 30);
            $table->date('client_date_naissance')->nullable();
            $table->string('permis_numero', 50)->nullable();

            // Prix figés au moment de la réservation (FCFA)
            $table->unsignedSmallInteger('nb_jours');
            $table->unsignedInteger('prix_jour');
            $table->unsignedInteger('sous_total_location');
            $table->unsignedInteger('remise_duree')->default(0);
            $table->unsignedInteger('total_extras')->default(0);
            $table->unsignedInteger('total_assurance')->default(0);
            $table->unsignedInteger('total_chauffeur')->default(0);
            $table->unsignedInteger('frais_livraison')->default(0);
            $table->unsignedInteger('frais_retour')->default(0);
            $table->unsignedInteger('remise_promo')->default(0);
            $table->unsignedInteger('total');
            $table->unsignedInteger('caution');
            $table->string('devise', 3)->default('XOF');

            $table->string('statut', 20)->default('en_attente')->index();            // en_attente | confirmee | en_cours | terminee | annulee | refusee
            $table->string('statut_paiement', 20)->default('non_paye')->index();     // non_paye | paye | rembourse | partiellement_rembourse
            $table->string('token_acces', 64)->unique();  // gestion de la réservation sans compte (lien e-mail)
            $table->text('notes_client')->nullable();
            $table->text('notes_internes')->nullable();
            $table->string('motif_annulation')->nullable();
            $table->timestamp('confirmee_le')->nullable();
            $table->timestamp('annulee_le')->nullable();
            $table->timestamp('prise_en_charge_le')->nullable();
            $table->timestamp('restituee_le')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Recherche de chevauchements pour la disponibilité
            $table->index(['vehicule_id', 'statut', 'debut', 'fin']);
            $table->index('client_email');
        });

        Schema::create('reservation_extras', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('extra_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nom', 100);           // copié pour l'historique
            $table->unsignedTinyInteger('quantite')->default(1);
            $table->unsignedInteger('prix_unitaire');
            $table->unsignedInteger('total');
        });

        Schema::create('paiements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('reservation_id')->constrained()->cascadeOnDelete();
            $table->string('reference', 40)->unique();
            $table->string('methode', 30);           // orange_money | mtn_momo | moov_money | wave | carte | especes
            $table->string('fournisseur', 30)->default('simulation'); // simulation | cinetpay | stripe…
            $table->unsignedInteger('montant');
            $table->string('devise', 3)->default('XOF');
            $table->string('statut', 20)->default('en_attente')->index(); // en_attente | reussi | echoue | rembourse
            $table->string('telephone', 30)->nullable();
            $table->json('donnees')->nullable();     // réponse brute du fournisseur
            $table->timestamp('paye_le')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('paiements');
        Schema::dropIfExists('reservation_extras');
        Schema::dropIfExists('reservations');
    }
};
