<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Table de récupération physique.
    // sleep_minutes est la source de vérité ; DailyLog.actual_sleep_minutes est mis à jour
    // par le contrôleur lors de chaque upsert de cette table.
    // Extensible plus tard : HRV, courbatures, qualité de sommeil, etc.

    public function up(): void
    {
        Schema::create('recovery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            $table->smallInteger('sleep_minutes')->nullable();          // ex: 450 = 7h30

            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recovery_logs');
    }
};
