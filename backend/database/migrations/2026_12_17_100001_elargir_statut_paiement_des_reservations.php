<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** « partiellement_rembourse » compte 23 caractères : la colonne d'origine (20) était trop courte. */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('statut_paiement', 30)->default('non_paye')->change();
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->string('statut_paiement', 20)->default('non_paye')->change();
        });
    }
};
