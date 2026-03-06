<?php

namespace Database\Seeders;

use App\Models\AIModel;
use Illuminate\Database\Seeder;

class AIModelSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Chat models
        AIModel::firstOrCreate(
            ['code' => 'gpt-4o'],
            [
                'name' => 'GPT-4o',
                'type' => 'Chat',
                'is_enabled' => true,
                'input_cost' => 2.50,  // $2.50 per million tokens
                'cached_input_cost' => 1.25,  // $1.25 per million tokens
                'output_cost' => 10.00,  // $10 per million tokens
                'purpose' => 'GPT-4o ("o" for "omni") is our versatile, high-intelligence flagship model. It accepts both text and image inputs, and produces text outputs (including Structured Outputs). It is the best model for most tasks, and is our most capable model outside of our o-series models.',
            ]
        );

        AIModel::firstOrCreate(
            ['code' => 'gpt-4o-mini'],
            [
                'name' => 'GPT-4o mini',
                'type' => 'Chat',
                'is_enabled' => true,
                'input_cost' => 1.50,  // $1.50 per million tokens
                'cached_input_cost' => 0.75,  // $0.75 per million tokens
                'output_cost' => 6.00,  // $6 per million tokens
                'purpose' => 'GPT-4o mini is a smaller, more affordable version of GPT-4o. It offers good performance at a lower cost, making it suitable for many everyday tasks.',
            ]
        );

        // Transcription models
        AIModel::firstOrCreate(
            ['code' => 'gpt-4o-mini-transcribe'],
            [
                'name' => 'GPT-4o mini Transcribe',
                'type' => 'Transcription',
                'is_enabled' => true,
                'input_cost' => 2.50,  // $2.50 per million tokens
                'output_cost' => 10.00,  // $10 per million tokens
                'audio_tokens_cost' => 3.00,  // $3 per million audio tokens
                'purpose' => 'GPT-4o mini Transcribe is a speech-to-text model that uses GPT-4o mini to transcribe audio. It offers improvements to word error rate and better language recognition and accuracy compared to original Whisper models. Use it for more accurate transcripts.',
            ]
        );

        AIModel::firstOrCreate(
            ['code' => 'gpt-4o-transcribe'],
            [
                'name' => 'GPT-4o Transcribe',
                'type' => 'Transcription',
                'is_enabled' => true,
                'input_cost' => 3.50,  // $3.50 per million tokens
                'output_cost' => 12.00,  // $12 per million tokens
                'audio_tokens_cost' => 6.00,  // $6 per million audio tokens
                'purpose' => 'GPT-4o Transcribe is a high-quality speech-to-text model that uses GPT-4o to transcribe audio. It provides superior accuracy and language recognition compared to other transcription models.',
            ]
        );
    }
}
