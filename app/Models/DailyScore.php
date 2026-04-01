<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DailyScore extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'score_type',
        'global_score',
        'training_score',
        'nutrition_score',
        'recovery_score',
        'activity_score',
        'habit_score',
        'summary',
        'meta_json',
    ];

    protected $casts = [
        'date'            => 'date',
        'global_score'    => 'integer',
        'training_score'  => 'integer',
        'nutrition_score' => 'integer',
        'recovery_score'  => 'integer',
        'activity_score'  => 'integer',
        'habit_score'     => 'integer',
        'meta_json'       => 'array',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
