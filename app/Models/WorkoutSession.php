<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WorkoutSession extends Model
{
    protected $table = 'sessions';

    protected $fillable = ['user_id', 'name', 'color', 'order'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sessionExercises()
    {
        return $this->hasMany(SessionExercise::class, 'session_id')->orderBy('order');
    }

    public function exercises()
    {
        return $this->belongsToMany(Exercise::class, 'session_exercises')
                    ->withPivot(['sets', 'reps', 'position_tip', 'tip', 'order'])
                    ->orderByPivot('order');
    }

    public function weekPlans()
    {
        return $this->hasMany(WeekPlan::class, 'session_id');
    }
}
