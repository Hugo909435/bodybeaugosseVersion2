<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SessionExercise extends Model
{
    protected $fillable = ['session_id', 'exercise_id', 'sets', 'reps', 'position_tip', 'tip', 'order', 'alternatives'];

    protected $casts = [
        'alternatives' => 'array',
    ];

    public function session()
    {
        return $this->belongsTo(WorkoutSession::class, 'session_id');
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }
}
