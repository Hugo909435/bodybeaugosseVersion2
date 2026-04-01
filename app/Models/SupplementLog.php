<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplementLog extends Model
{
    protected $fillable = ['supplement_id', 'user_id', 'taken_on'];

    protected $casts = [
        'taken_on' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function supplement()
    {
        return $this->belongsTo(Supplement::class);
    }
}
