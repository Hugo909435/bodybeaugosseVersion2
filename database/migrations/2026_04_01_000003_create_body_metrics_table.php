<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // NOTE : body_weights existe déjà (poids seul, utilisé dans StatsController).
    // body_metrics est la table enrichie : poids + composition corporelle.
    // Les deux coexistent — body_weights reste intacte pour ne pas casser les stats existantes.

    public function up(): void
    {
        Schema::create('body_metrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->date('date');

            $table->decimal('weight_kg', 5, 2)->nullable();
            $table->decimal('body_fat_percentage', 4, 1)->nullable();   // 0.0 – 99.9
            $table->decimal('muscle_percentage', 4, 1)->nullable();     // 0.0 – 99.9

            $table->timestamps();

            $table->unique(['user_id', 'date']);
            $table->index('date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_metrics');
    }
};
