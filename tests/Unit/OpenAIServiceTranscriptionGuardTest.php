<?php

namespace Tests\Unit;

use App\Models\AIModel;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Testing\ClientFake;
use OpenAI\Testing\Requests\TestRequest;
use Tests\TestCase;

class OpenAIServiceTranscriptionGuardTest extends TestCase
{
    use RefreshDatabase;

    public function test_transcribe_throws_when_model_is_not_approved(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audio/sample.m4a', 'dummy-audio-content');

        AIModel::query()->create([
            'name' => 'Approved Transcribe',
            'code' => 'gpt-4o-transcribe',
            'type' => 'Transcription',
            'is_enabled' => true,
            'audio_tokens_cost' => 6.0,
            'input_cost' => 0,
            'output_cost' => 0,
        ]);

        $service = new openAIService;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not approved');

        $service->transcribe('audio/sample.m4a', 'pl', 'not-approved-model');
    }

    public function test_transcribe_throws_when_language_code_is_invalid(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audio/sample.m4a', 'dummy-audio-content');

        AIModel::query()->create([
            'name' => 'Approved Transcribe',
            'code' => 'gpt-4o-transcribe',
            'type' => 'Transcription',
            'is_enabled' => true,
            'audio_tokens_cost' => 6.0,
            'input_cost' => 0,
            'output_cost' => 0,
        ]);

        $service = new openAIService;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('language code');

        $service->transcribe('audio/sample.m4a', 'Polish', 'gpt-4o-transcribe');
    }

    public function test_transcribe_preserves_original_exception_when_client_closes_stream(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('audio/sample.m4a', 'dummy-audio-content');

        AIModel::query()->create([
            'name' => 'Approved Transcribe',
            'code' => 'gpt-4o-transcribe',
            'type' => 'Transcription',
            'is_enabled' => true,
            'audio_tokens_cost' => 6.0,
            'input_cost' => 0,
            'output_cost' => 0,
        ]);

        $fakeClient = new class extends ClientFake
        {
            public function record(TestRequest $request): \OpenAI\Contracts\ResponseContract|\OpenAI\Contracts\ResponseStreamContract|string
            {
                if ($request->method() === 'transcribe') {
                    $payload = $request->args()[0] ?? [];
                    $file = $payload['file'] ?? null;

                    if (is_resource($file)) {
                        fclose($file);
                    }

                    throw new \RuntimeException('OpenAI API timeout');
                }

                return parent::record($request);
            }
        };

        OpenAI::swap($fakeClient);

        $service = new openAIService;

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('OpenAI API timeout');

        $service->transcribe('audio/sample.m4a', 'pl', 'gpt-4o-transcribe');
    }
}
