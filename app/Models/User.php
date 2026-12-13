<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;

class User extends Authenticatable
{
    use HasFactory;
    protected $table = 'users';

    protected $fillable = [
        'name',
        'login_id',
        'line_user_id',
        'password',
        'role',
    ];

    protected $hidden = [
        'password',
    ];

    public function unavailableDates()
    {
        return $this->hasMany(UnavailableDate::class);
    }

    public function shifts()
    {
        return $this->hasMany(Shift::class);
    }

    public function unavailableWeekdays()
    {
    return $this->hasMany(UnavailableWeekday::class);
    }
}