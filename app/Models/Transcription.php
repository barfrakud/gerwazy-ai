<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transcription extends Model
{
    protected $fillable = [
        'user_id',
        'text',
        'language',
        'model',
        'duration',
        'word_count',
        'character_count',
        'cost',
        'status',
    ];

    /**
     * Get the user that owns the transcription.
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the audio file associated with the transcription.
     */
    public function audioFile()
    {
        return $this->hasOne(AudioFile::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (Transcription $transcription): void {
            $transcription->audioFile?->delete();
        });
    }
}
