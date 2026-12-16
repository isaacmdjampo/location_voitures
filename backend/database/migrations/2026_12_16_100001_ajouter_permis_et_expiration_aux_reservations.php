<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->date('permis_obtenu_le')->nullable()->after('permis_numero');
            // Réservation non payée : le véhicule est libéré après cette échéance.
            $table->timestamp('expire_le')->nullable()->after('statut_paiement')->index();
            $table->unsignedInteger('km_inclus')->nullable()->after('caution'); // null = illimité
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['permis_obtenu_le', 'expire_le', 'km_inclus']);
        });
    }
};
