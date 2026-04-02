<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Les sous-scores peuvent être null quand ils ne sont pas applicables au type de journée.
    // Exemple : training_score = null un jour de repos (dimension exclue du calcul).
    // La contrainte NOT NULL était trop stricte par rapport au comportement réel du service.

    public function up(): void
    {
        Schema::table('daily_scores', function (Blueprint $table) {
            $table->unsignedTinyInteger('training_score')->nullable()->default(null)->change();
            $table->unsignedTinyInteger('nutrition_score')->nullable()->default(null)->change();
            $table->unsignedTinyInteger('recovery_score')->nullable()->default(null)->change();
            $table->unsignedTinyInteger('activity_score')->nullable()->default(null)->change();
            $table->unsignedTinyInteger('habit_score')->nullable()->default(null)->change();
        });
    }

    public function down(): void
    {
        Schema::table('daily_scores', function (Blueprint $table) {
            $table->unsignedTinyInteger('training_score')->nullable(false)->default(0)->change();
            $table->unsignedTinyInteger('nutrition_score')->nullable(false)->default(0)->change();
            $table->unsignedTinyInteger('recovery_score')->nullable(false)->default(0)->change();
            $table->unsignedTinyInteger('activity_score')->nullable(false)->default(0)->change();
            $table->unsignedTinyInteger('habit_score')->nullable(false)->default(0)->change();
        });
    }
};
