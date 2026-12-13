<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftChangeLog extends Model
{
    protected $fillable = [
        'shift_slot_id',
        'changed_by',
        'work_date',
        'shift_type',
        'change_type',
        'before_data',
        'after_data',
        'reason',
        'unavailable_consent',
        'notify_line',
    ];

    protected $casts = [
        'work_date' => 'date',
        'before_data' => 'array',
        'after_data' => 'array',
        'unavailable_consent' => 'boolean',
        'notify_line' => 'boolean',
    ];
}