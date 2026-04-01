<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BodyWeight extends Model
{
    protected $fillable = ['user_id', 'weight', 'recorded_on'];

    protected $casts = [
        'recorded_on' => 'date',
        'weight'      => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
