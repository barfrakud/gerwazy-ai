<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class AudioFile extends Model
{
    protected $fillable = [
        'transcription_id',
        'file_name',
        'original_name',
        'mime_type',
        'file_size',
        'extension',
        'path',
    ];

    /**
     * Get the transcription that owns the audio file.
     */
    public function transcription()
    {
        return $this->belongsTo(Transcription::class);
    }

    protected static function booted(): void
    {
        static::deleting(function (AudioFile $audioFile): void {
            if (! empty($audioFile->path)) {
                Storage::delete($audioFile->path);
            }
        });
    }
}
