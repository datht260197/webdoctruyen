<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CreatorDonation extends Model
{
    use HasFactory;

    protected $fillable = [
        'donor_id',
        'story_id',
        'item_type',
        'coins_value',
        'message',
    ];

    public function donor()
    {
        return $this->belongsTo(User::class, 'donor_id');
    }

    public function story()
    {
        return $this->belongsTo(Story::class);
    }
}
