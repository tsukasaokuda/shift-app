<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Shift extends Model
{
    protected $table = 'shifts';

    protected $fillable = [
        'user_id',
        'shift_slot_id',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shiftSlot()
    {
        return $this->belongsTo(ShiftSlot::class);
    }
}