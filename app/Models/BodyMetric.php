<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BodyMetric extends Model
{
    use HasFactory;

    // Table enrichie (poids + composition corporelle).
    // body_weights reste utilisée par StatsController pour l'historique existant.
    // Le nouveau dashboard utilisera body_metrics.

    protected $fillable = [
        'user_id',
        'date',
        'weight_kg',
        'body_fat_percentage',
        'muscle_percentage',
    ];

    protected $casts = [
        'date'                 => 'date',
        'weight_kg'            => 'float',
        'body_fat_percentage'  => 'float',
        'muscle_percentage'    => 'float',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
