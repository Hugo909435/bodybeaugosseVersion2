<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkoutLogExercise extends Model
{
    protected $fillable = [
        'workout_log_id',
        'exercise_id',
        'exercise_name',
        'order',
        'sets',
        'alternatives',
    ];

    protected $casts = [
        'sets'         => 'array',
        'alternatives' => 'array',
    ];

    public function log()
    {
        return $this->belongsTo(WorkoutLog::class, 'workout_log_id');
    }

    public function exercise()
    {
        return $this->belongsTo(Exercise::class);
    }
}
