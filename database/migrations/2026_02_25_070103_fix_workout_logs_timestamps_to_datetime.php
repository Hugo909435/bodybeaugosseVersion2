<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Truncate corrupted data before altering columns
        DB::table('workout_log_exercises')->delete();
        DB::table('workout_logs')->delete();

        Schema::table('workout_logs', function (Blueprint $table) {
            // TIMESTAMP has timezone conversion + auto-update side effects.
            // DATETIME stores exactly what PHP sends, no conversion, no auto-update.
            $table->dateTime('started_at')->change();
            $table->dateTime('finished_at')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('workout_logs', function (Blueprint $table) {
            $table->timestamp('started_at')->change();
            $table->timestamp('finished_at')->nullable()->change();
        });
    }
};
