<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkoutLog extends Model
{
    protected $fillable = ['user_id', 'session_id', 'started_at', 'finished_at', 'rpe'];

    protected $casts = [
        'started_at'  => 'datetime',
        'finished_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function session()
    {
        return $this->belongsTo(WorkoutSession::class, 'session_id');
    }

    public function exercises()
    {
        return $this->hasMany(WorkoutLogExercise::class)->orderBy('order');
    }
}
