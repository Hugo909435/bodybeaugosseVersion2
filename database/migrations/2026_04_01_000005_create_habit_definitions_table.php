<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Habitudes personnalisées de l'utilisateur.
    // Modèle identique au pattern Supplement/SupplementLog déjà en place.

    public function up(): void
    {
        Schema::create('habit_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();

            $table->string('name');                                     // ex: "Méditation 10 min"
            $table->string('category')->nullable();                     // ex: "santé", "sport", "mental"
            $table->unsignedTinyInteger('points_value')->default(1);    // poids dans le habit_score
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['user_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habit_definitions');
    }
};
