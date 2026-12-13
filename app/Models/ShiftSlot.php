<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShiftSlot extends Model
{
    protected $table = 'shift_slots';

    protected $fillable = [
        'work_date',
        'shift_type',
        'start_time',
        'end_time',
        'required_staff_count',
        'status'
    ];

    public function shifts()
    {
        return $this->hasMany(Shift::class);
    }
}