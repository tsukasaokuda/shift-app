<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnavailableWeekday extends Model
{
    protected $table = 'unavailable_weekdays';

    protected $fillable = [
        'user_id',
        'weekday',
        'shift_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}