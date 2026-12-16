<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            // Chaque rappel n'est envoyé qu'une fois : la date d'envoi sert de verrou.
            $table->timestamp('rappel_paiement_le')->nullable()->after('expire_le');
            $table->timestamp('rappel_depart_le')->nullable()->after('rappel_paiement_le');
        });
    }

    public function down(): void
    {
        Schema::table('reservations', function (Blueprint $table) {
            $table->dropColumn(['rappel_paiement_le', 'rappel_depart_le']);
        });
    }
};
