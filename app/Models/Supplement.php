<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Supplement extends Model
{
    protected $fillable = ['user_id', 'name'];

    public function logs()
    {
        return $this->hasMany(SupplementLog::class);
    }
}
