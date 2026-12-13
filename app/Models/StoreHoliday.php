<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreHoliday extends Model
{
    protected $table = 'store_holidays';

    protected $fillable = [
        'weekday',
        'shift_type',
    ];
}