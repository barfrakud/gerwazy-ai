<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Gerwazy Configuration
    |--------------------------------------------------------------------------
    */

    'app_version' => '1.6.0',

    'prompts_library_url' => env(
        'PROMPTS_LIBRARY_URL',
        'https://raw.githubusercontent.com/f/prompts.chat/main/prompts.csv'
    ),

    'models_pricing_url' => env('MODELS_PRICING_URL', ''),

    // Allows running development-only seeders outside local/testing when explicitly enabled.
    'allow_dev_seeders' => filter_var(env('ALLOW_DEV_SEEDERS', false), FILTER_VALIDATE_BOOLEAN),

    // Fallback pricing catalog used during model sync when no external catalog is configured.
    // Values are stored as USD per 1M tokens.
    'model_pricing_catalog' => [
        'gpt-4o' => [
            'name' => 'GPT-4o',
            'type' => 'Chat',
            'input_cost' => 2.50,
            'cached_input_cost' => 1.25,
            'output_cost' => 10.00,
        ],
        'gpt-4o-mini' => [
            'name' => 'GPT-4o mini',
            'type' => 'Chat',
            'input_cost' => 1.50,
            'cached_input_cost' => 0.75,
            'output_cost' => 6.00,
        ],
        'gpt-4o-transcribe' => [
            'name' => 'GPT-4o Transcribe',
            'type' => 'Transcription',
            'input_cost' => 3.50,
            'output_cost' => 12.00,
            'audio_tokens_cost' => 6.00,
        ],
        'gpt-4o-mini-transcribe' => [
            'name' => 'GPT-4o mini Transcribe',
            'type' => 'Transcription',
            'input_cost' => 2.50,
            'output_cost' => 10.00,
            'audio_tokens_cost' => 3.00,
        ],
        'whisper-1' => [
            'name' => 'Whisper-1',
            'type' => 'Transcription',
            'input_cost' => 0.00,
            'output_cost' => 0.00,
            'audio_tokens_cost' => 3.00,
        ],
    ],

];
