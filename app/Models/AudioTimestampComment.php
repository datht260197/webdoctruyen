<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AudioTimestampComment extends Model
{
    use HasFactory;

    protected $fillable = [
        'chapter_id',
        'user_id',
        'timestamp_seconds',
        'comment_text',
        'likes_count',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function chapter()
    {
        return $this->belongsTo(Chapter::class);
    }
}
