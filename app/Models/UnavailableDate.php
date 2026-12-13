<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UnavailableDate extends Model
{
    protected $table = 'unavailable_dates';

    protected $fillable = [
        'user_id',
        'date',
        'shift_type',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}