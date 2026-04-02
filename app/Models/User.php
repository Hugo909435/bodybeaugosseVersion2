<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'coach_enabled',
        'supplements_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at'   => 'datetime',
        'password'            => 'hashed',
        'coach_enabled'       => 'boolean',
        'supplements_enabled' => 'boolean',
    ];

    // ─── Relations existantes (entraînement) ─────────────────────────────────

    public function workoutLogs(): HasMany
    {
        return $this->hasMany(WorkoutLog::class);
    }

    public function bodyWeights(): HasMany
    {
        return $this->hasMany(BodyWeight::class);
    }

    public function supplements(): HasMany
    {
        return $this->hasMany(Supplement::class);
    }

    // ─── Relations wellness (nouvelles) ──────────────────────────────────────

    public function dailyLogs(): HasMany
    {
        return $this->hasMany(DailyLog::class);
    }

    public function bodyMetrics(): HasMany
    {
        return $this->hasMany(BodyMetric::class);
    }

    public function recoveryLogs(): HasMany
    {
        return $this->hasMany(RecoveryLog::class);
    }

    public function habitDefinitions(): HasMany
    {
        return $this->hasMany(HabitDefinition::class);
    }

    public function habitLogs(): HasMany
    {
        return $this->hasMany(HabitLog::class);
    }

    public function dailyScores(): HasMany
    {
        return $this->hasMany(DailyScore::class);
    }

    // ─── Intégrations externes ────────────────────────────────────────────────

    public function withingsAccount(): HasOne
    {
        return $this->hasOne(WithingsAccount::class);
    }
}
