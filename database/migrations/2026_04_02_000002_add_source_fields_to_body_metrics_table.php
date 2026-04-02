<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Ajout de la traçabilité de la source sur body_metrics.
    // source      : 'manual' (saisie utilisateur) ou 'withings' (importé)
    // synced_at   : horodatage du dernier import Withings pour cette ligne
    // external_id : grpid Withings — permet d'éviter les doublons à l'import

    public function up(): void
    {
        Schema::table('body_metrics', function (Blueprint $table) {
            $table->string('source')->default('manual')->after('muscle_percentage');
            $table->timestamp('synced_at')->nullable()->after('source');
            $table->string('external_id')->nullable()->after('synced_at');
        });
    }

    public function down(): void
    {
        Schema::table('body_metrics', function (Blueprint $table) {
            $table->dropColumn(['source', 'synced_at', 'external_id']);
        });
    }
};
