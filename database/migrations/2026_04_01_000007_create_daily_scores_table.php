<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Score journalier calculé et persisté.
    // Calculé par DailyScoreService puis stocké ici pour l'historique et les graphiques.
    // meta_json : données brutes de calcul (ex: détail des ratios, nombre d'habitudes, etc.)

    public function up(): void
    {
        Schema::create('daily_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            $table->enum('score_type', ['training_day', 'rest_day']);

            // Scores de 0 à 100
            $table->unsignedTinyInteger('global_score')->default(0);
            $table->unsignedTinyInteger('training_score')->default(0);
            $table->unsignedTinyInteger('nutrition_score')->default(0);
            $table->unsignedTinyInteger('recovery_score')->default(0);
            $table->unsignedTinyInteger('activity_score')->default(0);
            $table->unsignedTinyInteger('habit_score')->default(0);

            $table->text('summary')->nullable();       // résumé textuel auto-généré
            $table->json('meta_json')->nullable();     // données brutes pour audit/debug

            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_scores');
    }
};
