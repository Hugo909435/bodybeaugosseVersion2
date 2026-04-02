<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WithingsAccount extends Model
{
    protected $fillable = [
        'user_id',
        'withings_user_id',
        'access_token',
        'refresh_token',
        'expires_at',
        'scopes',
        'last_sync_at',
    ];

    protected $hidden = [
        'access_token',
        'refresh_token',
    ];

    protected $casts = [
        'expires_at'   => 'datetime',
        'last_sync_at' => 'datetime',
    ];

    // ─── Relations ───────────────────────────────────────────────────────────

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Helpers ─────────────────────────────────────────────────────────────

    public function isTokenExpired(): bool
    {
        return $this->expires_at->isPast();
    }
}
