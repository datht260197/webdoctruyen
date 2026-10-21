<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Chapter extends Model
{
    use HasFactory;

    protected $fillable = [
        'story_id',
        'chapter_number',
        'title',
        'slug',
        'type',
        'text_content',
        'audio_url',
        'audio_duration',
        'view_count',
    ];

    protected $casts = [
        'chapter_number' => 'float',
        'audio_duration' => 'integer',
        'view_count' => 'integer',
    ];

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function getPreviousChapterAttribute()
    {
        return Chapter::where('story_id', $this->story_id)
            ->where('chapter_number', '<', $this->chapter_number)
            ->orderBy('chapter_number', 'desc')
            ->first();
    }

    public function getNextChapterAttribute()
    {
        return Chapter::where('story_id', $this->story_id)
            ->where('chapter_number', '>', $this->chapter_number)
            ->orderBy('chapter_number', 'asc')
            ->first();
    }
}
