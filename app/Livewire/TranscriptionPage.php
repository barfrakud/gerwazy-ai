<?php

namespace App\Livewire;

use App\Models\AudioFile;
use App\Models\Transcription;
use App\Services\openAIService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class TranscriptionPage extends Component
{
    use WithFileUploads;

    private const ALLOWED_EXTENSIONS = ['mp3', 'mp4', 'wav', 'mpeg', 'mpga', 'm4a', 'webm', '3gp'];

    private const ALLOWED_MIME_TYPES = [
        'audio/mpeg',
        'audio/mp3',
        'audio/wav',
        'audio/x-wav',
        'audio/mpga',
        'audio/mp4',
        'audio/m4a',
        'audio/x-m4a',
        'audio/mp4a-latm',
        'audio/aac',
        'audio/aacp',
        'audio/3gpp',
        'video/mp4',
        'video/webm',
        'video/3gpp',
    ];

    public $file;

    public $language = '';

    public $model = '';

    public $availableLanguages = [
        'Polish' => 'pl',
        'English' => 'en',
        'German' => 'de',
        'Greek' => 'el',
        'Spanish' => 'es',
        'French' => 'fr',
        'Italian' => 'it',
        'Portuguese' => 'pt',
    ];

    public $availableModels = [];

    protected openAIService $openAIService;

    public $message = [];

    public $transcriptionCost = null;

    public function boot(openAIService $openAIService): void
    {
        $this->openAIService = $openAIService;
    }

    public function mount(): void
    {
        $this->refreshAvailableModels();
    }

    public function transcribe(): void
    {
        if (! $this->ensureRateLimit()) {
            return;
        }

        $this->validate([
            'file' => 'required|file|max:25000',
            'language' => ['required', Rule::in(array_keys($this->availableLanguages))],
            'model' => ['required', Rule::in(array_keys($this->availableModels))],
        ]);

        $mimeType = (string) $this->file->getMimeType();
        $extension = Str::lower((string) $this->file->getClientOriginalExtension());

        if (! $this->isSupportedAudioFormat($mimeType, $extension)) {
            $this->addError('file', 'The file must be a valid audio file (mp3, mp4, wav, mpeg, mpga, m4a, webm, 3gp).');

            return;
        }

        $languageCode = $this->availableLanguages[$this->language];
        $originalName = (string) $this->file->getClientOriginalName();
        $fileName = sprintf('%s_%s.%s', now()->timestamp, Str::uuid()->toString(), $extension);
        $filePath = $this->file->storeAs('audio', $fileName);

        try {
            $response = $this->openAIService->transcribe(
                $filePath,
                $languageCode,
                $this->model
            );
        } catch (Throwable $exception) {
            $errorReference = $this->generateTranscriptionErrorReference();

            Log::error('Transcription failed in Livewire component.', [
                'transcription_error_reference' => $errorReference,
                'user_id' => Auth::id(),
                'selected_model' => $this->model,
                'selected_language' => $languageCode,
                'original_name' => $originalName,
                'mime_type' => $mimeType,
                'extension' => $extension,
                'stored_path' => $filePath,
                'exception_class' => $exception::class,
                'exception_message' => $exception->getMessage(),
            ]);

            Storage::delete($filePath);
            report($exception);
            $this->addError('file', $this->resolveTranscriptionErrorMessage($exception, $errorReference));

            return;
        }

        $transcriptionText = (string) ($response->text ?? '');
        $duration = (float) ($response->duration ?? 0);
        $wordCount = (int) ($response->word_count ?? str_word_count($transcriptionText));
        $characterCount = (int) ($response->character_count ?? strlen($transcriptionText));
        $modelLabel = $this->availableModels[$this->model]['name'] ?? $this->model;

        $this->message = [
            'duration' => $duration,
            'text' => $transcriptionText,
            'language_name' => $this->language,
            'language_code' => $languageCode,
            'model' => $modelLabel,
            'model_code' => $this->model,
            'word_count' => $wordCount,
            'character_count' => $characterCount,
            'used_fallback_conversion' => (bool) ($response->used_fallback_conversion ?? false),
        ];

        $this->calculateTranscriptionCost($duration, $this->model);

        $transcription = Transcription::create([
            'user_id' => Auth::id(),
            'text' => $transcriptionText,
            'language' => $languageCode,
            'model' => $this->model,
            'duration' => $duration,
            'word_count' => $wordCount,
            'character_count' => $characterCount,
            'cost' => $this->transcriptionCost['cost'] ?? 0,
            'status' => 'completed',
        ]);

        $this->dispatch('transcriptionAdded');

        AudioFile::create([
            'transcription_id' => $transcription->id,
            'file_name' => $fileName,
            'original_name' => $originalName,
            'mime_type' => $mimeType !== '' ? $mimeType : 'application/octet-stream',
            'file_size' => $this->file->getSize(),
            'extension' => $extension,
            'path' => $filePath,
        ]);

        $this->reset('file');
    }

    public function render()
    {
        return view('livewire.transcription-page');
    }

    private function refreshAvailableModels(): void
    {
        $this->availableModels = $this->openAIService->availableTranscriptionModels();

        if (
            (! empty($this->availableModels) && $this->model === '')
            || (! empty($this->availableModels) && ! array_key_exists($this->model, $this->availableModels))
        ) {
            $this->model = array_key_first($this->availableModels);
        }
    }

    private function calculateTranscriptionCost(float $durationInSeconds, string $model): void
    {
        $minutes = max(1, (int) ceil($durationInSeconds / 60));
        $ratePerMinute = (float) ($this->availableModels[$model]['cost_per_minute'] ?? 0);
        $cost = $minutes * $ratePerMinute;

        $this->transcriptionCost = [
            'minutes' => $minutes,
            'cost' => round($cost, 4),
            'model' => $this->availableModels[$model]['name'] ?? $model,
            'rate_per_minute' => round($ratePerMinute, 4),
        ];
    }

    private function ensureRateLimit(): bool
    {
        $identifier = Auth::id() ?: request()->ip();
        $minuteKey = "ai:transcribe:minute:{$identifier}";
        $dailyKey = "ai:transcribe:day:{$identifier}";

        if (RateLimiter::tooManyAttempts($minuteKey, 6)) {
            $seconds = RateLimiter::availableIn($minuteKey);
            $this->addError('file', "Per-minute transcription limit exceeded. Try again in {$seconds}s.");

            return false;
        }

        if (RateLimiter::tooManyAttempts($dailyKey, 40)) {
            $seconds = RateLimiter::availableIn($dailyKey);
            $minutes = max(1, (int) ceil($seconds / 60));
            $this->addError('file', "Daily transcription limit reached. Try again in about {$minutes} min.");

            return false;
        }

        RateLimiter::hit($minuteKey, 60);
        RateLimiter::hit($dailyKey, 86400);

        return true;
    }

    private function isSupportedAudioFormat(string $mimeType, string $extension): bool
    {
        if (! in_array($extension, self::ALLOWED_EXTENSIONS, true)) {
            return false;
        }

        if ($mimeType === '' || $mimeType === 'application/octet-stream') {
            return true;
        }

        return in_array($mimeType, self::ALLOWED_MIME_TYPES, true);
    }

    private function resolveTranscriptionErrorMessage(Throwable $exception, string $errorReference): string
    {
        $message = Str::lower($exception->getMessage());

        if (str_contains($message, 'approved transcription model')) {
            return "Selected transcription model is no longer available. Please choose another model. Reference: {$errorReference}";
        }

        if (str_contains($message, 'language code')) {
            return "Selected language is invalid. Please choose a valid language and try again. Reference: {$errorReference}";
        }

        if (str_contains($message, 'file is too large') || str_contains($message, 'maximum content size')) {
            return "Audio file is too large for direct transcription. Upload a smaller file or split it into smaller parts. Reference: {$errorReference}";
        }

        if (
            str_contains($message, 'timeout')
            || str_contains($message, 'timed out')
            || str_contains($message, 'curl error 28')
        ) {
            return "Transcription request timed out. Please try again in a moment. Reference: {$errorReference}";
        }

        if (
            str_contains($message, 'unsupported audio format')
            || str_contains($message, 'invalid file format')
            || str_contains($message, 'could not decode')
            || str_contains($message, 'decode')
        ) {
            return "Uploaded audio format is not supported by the selected model. Try a different file or model. Reference: {$errorReference}";
        }

        return "Unable to transcribe this file right now. Please try again in a moment. Reference: {$errorReference}";
    }

    private function generateTranscriptionErrorReference(): string
    {
        return 'TRX-'.Str::upper(Str::random(8));
    }
}
