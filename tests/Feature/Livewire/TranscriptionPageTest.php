<?php

namespace Tests\Feature\Livewire;

use App\Livewire\TranscriptionPage;
use App\Models\User;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class TranscriptionPageTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_user_can_transcribe_android_m4a_with_selected_model_and_language(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('availableTranscriptionModels')
            ->atLeast()
            ->once()
            ->andReturn([
                'gpt-4o-mini-transcribe' => [
                    'name' => 'GPT-4o mini transcribe',
                    'id' => 'gpt-4o-mini-transcribe',
                    'description' => 'Transcription model',
                    'cost_per_minute' => 0.6,
                    'cost_label' => '$0.6000/min',
                ],
            ]);
        $service->shouldReceive('transcribe')
            ->once()
            ->withArgs(function (string $filePath, string $language, string $model): bool {
                return str_starts_with($filePath, 'audio/')
                    && $language === 'pl'
                    && $model === 'gpt-4o-mini-transcribe';
            })
            ->andReturn((object) [
                'text' => 'To jest testowa transkrypcja',
                'duration' => 61.2,
                'word_count' => 4,
                'character_count' => 27,
                'used_fallback_conversion' => true,
            ]);

        $this->app->instance(openAIService::class, $service);

        Livewire::actingAs($user)
            ->test(TranscriptionPage::class)
            ->set('model', 'gpt-4o-mini-transcribe')
            ->set('language', 'Polish')
            ->set('file', UploadedFile::fake()->create('android-recording.m4a', 512, 'video/mp4'))
            ->call('transcribe')
            ->assertHasNoErrors()
            ->assertSet('message.language_code', 'pl')
            ->assertSet('message.model_code', 'gpt-4o-mini-transcribe')
            ->assertSet('message.used_fallback_conversion', true)
            ->assertSet('message.text', 'To jest testowa transkrypcja');

        $this->assertDatabaseHas('transcriptions', [
            'user_id' => $user->id,
            'language' => 'pl',
            'model' => 'gpt-4o-mini-transcribe',
            'status' => 'completed',
        ]);

        $this->assertDatabaseHas('audio_files', [
            'original_name' => 'android-recording.m4a',
            'extension' => 'm4a',
        ]);

    }

    public function test_transcribe_rejects_unsupported_file_format(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('availableTranscriptionModels')
            ->atLeast()
            ->once()
            ->andReturn([
                'gpt-4o-mini-transcribe' => [
                    'name' => 'GPT-4o mini transcribe',
                    'id' => 'gpt-4o-mini-transcribe',
                    'description' => 'Transcription model',
                    'cost_per_minute' => 0.6,
                    'cost_label' => '$0.6000/min',
                ],
            ]);
        $service->shouldNotReceive('transcribe');

        $this->app->instance(openAIService::class, $service);

        Livewire::actingAs($user)
            ->test(TranscriptionPage::class)
            ->set('model', 'gpt-4o-mini-transcribe')
            ->set('language', 'Polish')
            ->set('file', UploadedFile::fake()->create('notes.txt', 10, 'text/plain'))
            ->call('transcribe')
            ->assertHasErrors(['file']);

        $this->assertDatabaseCount('transcriptions', 0);
        $this->assertDatabaseCount('audio_files', 0);
    }

    public function test_transcribe_shows_validation_errors_when_model_or_language_is_missing(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('availableTranscriptionModels')
            ->atLeast()
            ->once()
            ->andReturn([
                'gpt-4o-mini-transcribe' => [
                    'name' => 'GPT-4o mini transcribe',
                    'id' => 'gpt-4o-mini-transcribe',
                    'description' => 'Transcription model',
                    'cost_per_minute' => 0.6,
                    'cost_label' => '$0.6000/min',
                ],
            ]);
        $service->shouldNotReceive('transcribe');

        $this->app->instance(openAIService::class, $service);

        Livewire::actingAs($user)
            ->test(TranscriptionPage::class)
            ->set('model', '')
            ->set('language', '')
            ->set('file', UploadedFile::fake()->create('android-recording.m4a', 512, 'audio/mp4'))
            ->call('transcribe')
            ->assertHasErrors(['model', 'language']);
    }

    public function test_transcribe_handles_service_error_and_cleans_up_saved_audio_file(): void
    {
        Storage::fake('local');
        $user = User::factory()->create();

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('availableTranscriptionModels')
            ->atLeast()
            ->once()
            ->andReturn([
                'gpt-4o-mini-transcribe' => [
                    'name' => 'GPT-4o mini transcribe',
                    'id' => 'gpt-4o-mini-transcribe',
                    'description' => 'Transcription model',
                    'cost_per_minute' => 0.6,
                    'cost_label' => '$0.6000/min',
                ],
            ]);
        $service->shouldReceive('transcribe')
            ->once()
            ->andThrow(new \RuntimeException('OpenAI API timeout'));

        $this->app->instance(openAIService::class, $service);

        Livewire::actingAs($user)
            ->test(TranscriptionPage::class)
            ->set('model', 'gpt-4o-mini-transcribe')
            ->set('language', 'Polish')
            ->set('file', UploadedFile::fake()->create('android-recording.m4a', 512, 'audio/mp4'))
            ->call('transcribe')
            ->assertHasErrors(['file'])
            ->assertSee('Reference: TRX-');

        $this->assertDatabaseCount('transcriptions', 0);
        $this->assertDatabaseCount('audio_files', 0);
    }
}
