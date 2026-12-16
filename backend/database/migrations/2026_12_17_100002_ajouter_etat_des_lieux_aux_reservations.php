<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** État des lieux au départ et au retour : kilométrage, carburant (en quarts de réservoir), remarques. */
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->unsignedInteger('km_depart')->nullable()->after('restituee_le');
            $table->unsignedInteger('km_retour')->nullable()->after('km_depart');
            $table->unsignedTinyInteger('carburant_depart')->nullable()->after('km_retour'); // 0 à 4 quarts
            $table->unsignedTinyInteger('carburant_retour')->nullable()->after('carburant_depart');
            $table->text('remarques_depart')->nullable()->after('carburant_retour');
            $table->text('remarques_retour')->nullable()->after('remarques_depart');
            $table->index(['statut', 'fin']); // retours du jour et retards
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropIndex(['statut', 'fin']);
            $table->dropColumn(['km_depart', 'km_retour', 'carburant_depart', 'carburant_retour', 'remarques_depart', 'remarques_retour']);
        });
    }
};
