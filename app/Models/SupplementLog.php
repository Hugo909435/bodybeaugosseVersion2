<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplementLog extends Model
{
    protected $fillable = ['supplement_id', 'user_id', 'taken_on'];

    public function supplement()
    {
        return $this->belongsTo(Supplement::class);
    }
}
