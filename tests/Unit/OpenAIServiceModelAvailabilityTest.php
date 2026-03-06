<?php

namespace Tests\Unit;

use App\Models\AIModel;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Laravel\Facades\OpenAI;
use OpenAI\Resources\Chat as ChatResource;
use OpenAI\Responses\Chat\CreateResponse;
use Tests\TestCase;

class OpenAIServiceModelAvailabilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_available_gpt_models_returns_only_approved_chat_models(): void
    {
        AIModel::query()->create([
            'name' => 'GPT Chat Enabled',
            'code' => 'gpt-chat-enabled',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 2.50,
            'output_cost' => 10.00,
        ]);

        AIModel::query()->create([
            'name' => 'GPT Chat Disabled',
            'code' => 'gpt-chat-disabled',
            'type' => 'Chat',
            'is_enabled' => false,
            'input_cost' => 2.50,
            'output_cost' => 10.00,
        ]);

        AIModel::query()->create([
            'name' => 'Transcribe Enabled',
            'code' => 'gpt-transcribe-enabled',
            'type' => 'Transcription',
            'is_enabled' => true,
            'input_cost' => 2.50,
            'output_cost' => 10.00,
            'audio_tokens_cost' => 3.00,
        ]);

        $service = new openAIService;
        $models = $service->availableGPTModels();

        $this->assertArrayHasKey('gpt-chat-enabled', $models);
        $this->assertArrayNotHasKey('gpt-chat-disabled', $models);
        $this->assertArrayNotHasKey('gpt-transcribe-enabled', $models);
    }

    public function test_available_transcription_models_returns_only_approved_transcription_models(): void
    {
        AIModel::query()->create([
            'name' => 'Transcribe Enabled',
            'code' => 'gpt-transcribe-enabled',
            'type' => 'Transcription',
            'is_enabled' => true,
            'input_cost' => 2.50,
            'output_cost' => 10.00,
            'audio_tokens_cost' => 3.00,
        ]);

        AIModel::query()->create([
            'name' => 'Transcribe Disabled',
            'code' => 'gpt-transcribe-disabled',
            'type' => 'Transcription',
            'is_enabled' => false,
            'input_cost' => 2.50,
            'output_cost' => 10.00,
            'audio_tokens_cost' => 3.00,
        ]);

        AIModel::query()->create([
            'name' => 'Chat Enabled',
            'code' => 'gpt-chat-enabled',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 2.50,
            'output_cost' => 10.00,
        ]);

        $service = new openAIService;
        $models = $service->availableTranscriptionModels();

        $this->assertArrayHasKey('gpt-transcribe-enabled', $models);
        $this->assertArrayNotHasKey('gpt-transcribe-disabled', $models);
        $this->assertArrayNotHasKey('gpt-chat-enabled', $models);
    }

    public function test_ask_throws_when_model_is_not_approved(): void
    {
        $service = new openAIService;

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('not approved');

        $service->ask('not-approved-model', 128, 0.3, [
            ['role' => 'user', 'content' => 'Hello'],
        ]);
    }

    public function test_ask_retries_with_max_completion_tokens_when_model_rejects_max_tokens(): void
    {
        AIModel::query()->create([
            'name' => 'GPT 4.1 Mini',
            'code' => 'gpt-4.1-mini',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 0.4,
            'output_cost' => 1.6,
        ]);

        $fake = OpenAI::fake([
            new ErrorException([
                'message' => "Unsupported parameter: 'max_tokens' is not supported with this model. Use 'max_completion_tokens' instead.",
                'type' => 'invalid_request_error',
                'code' => 'unsupported_parameter',
            ], 400),
            CreateResponse::fake([
                'model' => 'gpt-4.1-mini',
            ]),
        ]);

        $service = new openAIService;
        $response = $service->ask('gpt-4.1-mini', 321, 0.3, [
            ['role' => 'user', 'content' => 'Hello'],
        ]);

        $this->assertSame('gpt-4.1-mini', $response->model);
        $fake->assertSent(ChatResource::class, 2);

        $fake->assertSent(ChatResource::class, static function (string $method, array $parameters): bool {
            return $method === 'create'
                && array_key_exists('max_tokens', $parameters)
                && $parameters['max_tokens'] === 321
                && ! array_key_exists('max_completion_tokens', $parameters);
        });

        $fake->assertSent(ChatResource::class, static function (string $method, array $parameters): bool {
            return $method === 'create'
                && ! array_key_exists('max_tokens', $parameters)
                && ($parameters['max_completion_tokens'] ?? null) === 321;
        });
    }

    public function test_ask_does_not_retry_for_non_token_related_openai_errors(): void
    {
        AIModel::query()->create([
            'name' => 'GPT 4.1 Mini',
            'code' => 'gpt-4.1-mini',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 0.4,
            'output_cost' => 1.6,
        ]);

        $fake = OpenAI::fake([
            new ErrorException([
                'message' => 'Rate limit reached.',
                'type' => 'rate_limit_error',
                'code' => 'rate_limit_exceeded',
            ], 429),
        ]);

        $service = new openAIService;

        try {
            $service->ask('gpt-4.1-mini', 321, 0.3, [
                ['role' => 'user', 'content' => 'Hello'],
            ]);
            $this->fail('Expected OpenAI error to be thrown.');
        } catch (ErrorException $exception) {
            $this->assertSame(429, $exception->getStatusCode());
            $this->assertSame('rate_limit_exceeded', $exception->getErrorCode());
        }

        $fake->assertSent(ChatResource::class, 1);
    }

    public function test_ask_retries_without_temperature_when_model_rejects_custom_temperature(): void
    {
        AIModel::query()->create([
            'name' => 'GPT 5 Nano',
            'code' => 'gpt-5-nano',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 0.4,
            'output_cost' => 1.6,
        ]);

        $fake = OpenAI::fake([
            new ErrorException([
                'message' => "Unsupported value: 'temperature' does not support 0.3 with this model. Only the default (1) value is supported.",
                'type' => 'invalid_request_error',
                'code' => 'unsupported_value',
            ], 400),
            CreateResponse::fake([
                'model' => 'gpt-5-nano',
            ]),
        ]);

        $service = new openAIService;
        $response = $service->ask('gpt-5-nano', 321, 0.3, [
            ['role' => 'user', 'content' => 'Hello'],
        ]);

        $this->assertSame('gpt-5-nano', $response->model);
        $fake->assertSent(ChatResource::class, 2);

        $fake->assertSent(ChatResource::class, static function (string $method, array $parameters): bool {
            return $method === 'create'
                && array_key_exists('temperature', $parameters)
                && (float) $parameters['temperature'] === 0.3;
        });

        $fake->assertSent(ChatResource::class, static function (string $method, array $parameters): bool {
            return $method === 'create'
                && ! array_key_exists('temperature', $parameters);
        });
    }
}
