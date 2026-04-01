<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('daily_log_id')->constrained('daily_logs')->cascadeOnDelete();

            $table->string('name');                                    // ex: "Déjeuner", "Post-training shake"
            $table->time('eaten_at')->nullable();                      // heure du repas

            // Totaux nutritionnels du repas (pas de détail par aliment)
            $table->smallInteger('total_calories')->default(0);
            $table->decimal('total_protein', 5, 1)->default(0);
            $table->decimal('total_carbs', 5, 1)->default(0);
            $table->decimal('total_fat', 5, 1)->default(0);

            $table->text('notes')->nullable();

            $table->timestamps();

            $table->index(['daily_log_id']);
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meals');
    }
};
