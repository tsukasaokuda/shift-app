<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StoreHolidayDate extends Model
{
    protected $fillable = [
        'holiday_date',
        'shift_type',
    ];
}