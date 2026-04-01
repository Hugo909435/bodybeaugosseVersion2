<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            // Objectifs journaliers
            $table->smallInteger('calories_target')->nullable();
            $table->decimal('protein_target', 5, 1)->nullable();
            $table->decimal('carbs_target', 5, 1)->nullable();
            $table->decimal('fat_target', 5, 1)->nullable();
            $table->smallInteger('water_target_ml')->nullable();
            $table->integer('steps_target')->nullable();
            $table->smallInteger('sleep_target_minutes')->nullable();

            // Réalisé journalier (peut être calculé depuis les repas ou saisi manuellement)
            $table->smallInteger('actual_calories')->nullable();
            $table->decimal('actual_protein', 5, 1)->nullable();
            $table->decimal('actual_carbs', 5, 1)->nullable();
            $table->decimal('actual_fat', 5, 1)->nullable();
            $table->smallInteger('actual_water_ml')->nullable();
            $table->integer('actual_steps')->nullable();
            $table->smallInteger('actual_sleep_minutes')->nullable();  // source : RecoveryLog

            $table->boolean('training_day')->default(false);           // auto-détectable depuis WorkoutLog
            $table->text('notes')->nullable();

            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_logs');
    }
};
