<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Exercise extends Model
{
    protected $fillable = ['user_id', 'name', 'muscles', 'category', 'is_global'];

    protected $casts = [
        'muscles'   => 'array',
        'is_global' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sessions()
    {
        return $this->belongsToMany(WorkoutSession::class, 'session_exercises', 'exercise_id', 'session_id')
                    ->withPivot(['sets', 'reps', 'position_tip', 'tip', 'order']);
    }

    public function scopeAvailableFor($query, $userId)
    {
        return $query->where('is_global', true)
                     ->orWhere('user_id', $userId);
    }
}
