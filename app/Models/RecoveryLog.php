<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecoveryLog extends Model
{
    use HasFactory;

    // Source de vérité pour le sommeil.
    // Lors de l'upsert, le contrôleur met à jour DailyLog.actual_sleep_minutes.
    // Extensible : ajouter HRV, qualité de sommeil (1-5), courbatures, etc.

    protected $fillable = [
        'user_id',
        'date',
        'sleep_minutes',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Accesseur utilitaire ─────────────────────────────────────────────────

    /**
     * Retourne le sommeil formaté ex: "7h30".
     */
    public function getSleepFormattedAttribute(): ?string
    {
        if ($this->sleep_minutes === null) {
            return null;
        }

        $h = intdiv($this->sleep_minutes, 60);
        $m = $this->sleep_minutes % 60;

        return $m > 0 ? "{$h}h{$m}" : "{$h}h";
    }
}
