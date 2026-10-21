<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserGamification extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'exp',
        'level',
        'current_streak_days',
        'longest_streak_days',
        'last_activity_date',
        'total_reading_seconds',
        'total_listening_seconds',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
