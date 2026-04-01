<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Meal extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'daily_log_id',
        'name',
        'eaten_at',
        'total_calories',
        'total_protein',
        'total_carbs',
        'total_fat',
        'notes',
    ];

    protected $casts = [
        'total_protein' => 'float',
        'total_carbs'   => 'float',
        'total_fat'     => 'float',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function dailyLog(): BelongsTo
    {
        return $this->belongsTo(DailyLog::class);
    }
}
