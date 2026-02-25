<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('body_weights', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->decimal('weight', 5, 1); // ex: 78.5 kg
            $table->date('recorded_on');
            $table->timestamps();
            $table->unique(['user_id', 'recorded_on']); // une seule entrée par jour
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('body_weights');
    }
};
