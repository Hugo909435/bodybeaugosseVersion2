<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeekPlan extends Model
{
    protected $fillable = ['user_id', 'day', 'session_id'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function session()
    {
        return $this->belongsTo(WorkoutSession::class, 'session_id');
    }
}
