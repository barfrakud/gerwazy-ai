<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AIModel extends Model
{
    protected $table = 'models';

    protected $fillable = [
        'name',
        'code',
        'type',
        'is_enabled',
        'is_from_openai',
        'is_available_in_api',
        'last_synced_at',
        'input_cost',
        'cached_input_cost',
        'output_cost',
        'audio_tokens_cost',
        'purpose',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'is_from_openai' => 'boolean',
        'is_available_in_api' => 'boolean',
        'last_synced_at' => 'datetime',
        'input_cost' => 'float',
        'cached_input_cost' => 'float',
        'output_cost' => 'float',
        'audio_tokens_cost' => 'float',
    ];

    /**
     * Get the formatted input cost with dollar sign per million tokens
     *
     * @return string
     */
    public function getFormattedInputCostAttribute()
    {
        return $this->formatCostPerMillion($this->input_cost);
    }

    /**
     * Get the formatted cached input cost with dollar sign per million tokens
     *
     * @return string|null
     */
    public function getFormattedCachedInputCostAttribute()
    {
        return $this->formatCostPerMillion($this->cached_input_cost);
    }

    /**
     * Get the formatted output cost with dollar sign per million tokens
     *
     * @return string
     */
    public function getFormattedOutputCostAttribute()
    {
        return $this->formatCostPerMillion($this->output_cost);
    }

    /**
     * Get the formatted audio tokens cost with dollar sign per million tokens
     *
     * @return string|null
     */
    public function getFormattedAudioTokensCostAttribute()
    {
        return $this->formatCostPerMillion($this->audio_tokens_cost);
    }

    /**
     * Check if the model is a chat model
     *
     * @return bool
     */
    public function isChatModel()
    {
        return $this->type === 'Chat';
    }

    /**
     * Check if the model is a transcription model
     *
     * @return bool
     */
    public function isTranscriptionModel()
    {
        return $this->type === 'Transcription';
    }

    public function scopeApproved($query)
    {
        return $query->where('is_enabled', true);
    }

    public function scopeChat($query)
    {
        return $query->where('type', 'Chat');
    }

    public function scopeTranscription($query)
    {
        return $query->where('type', 'Transcription');
    }

    private function formatCostPerMillion(?float $cost): string
    {
        if ($cost === null || $cost <= 0) {
            return 'n/a';
        }

        return '$'.number_format($cost, 2);
    }
}
