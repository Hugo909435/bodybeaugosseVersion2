<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('withings_accounts', function (Blueprint $table) {
            $table->id();
            // Une seule connexion Withings par utilisateur
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();

            $table->string('withings_user_id')->nullable();
            $table->text('access_token');
            $table->text('refresh_token');
            $table->timestamp('expires_at');
            $table->string('scopes')->nullable();
            $table->timestamp('last_sync_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('withings_accounts');
    }
};
