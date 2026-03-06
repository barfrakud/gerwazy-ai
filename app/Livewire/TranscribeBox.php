<?php

namespace App\Livewire;

use App\Services\openAIService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Component;
use Livewire\WithFileUploads;

class TranscribeBox extends Component
{
    use WithFileUploads;

    public $file;

    public $language;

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

    protected $openAIService;

    public $message = [];

    public function boot(openAIService $openAIService)
    {
        $this->openAIService = $openAIService;
    }

    public function transcribe()
    {
        if (! $this->ensureRateLimit()) {
            return;
        }

        $this->validate([
            'file' => 'required|file|max:25000',
            'language' => 'required',
        ]);

        // Ręczna walidacja MIME type, aby uwzględnić video/3gpp dla plików m4a
        $mimeType = $this->file->getMimeType();
        $extension = $this->file->getClientOriginalExtension();

        $allowedMimeTypes = [
            'audio/mpeg', 'audio/mp3', 'audio/wav', 'audio/x-wav',
            'audio/mpga', 'audio/mp4', 'audio/m4a', 'audio/x-m4a',
            'audio/mp4a-latm', 'video/mp4', 'video/webm', 'video/3gpp',
        ];

        if (! in_array($mimeType, $allowedMimeTypes)) {
            $this->addError('file', 'The file must be a valid audio file (mp3, mp4, wav, mpeg, mpga, m4a, webm).');

            return;
        }
        $filePath = $this->file->storeAs($this->file->getClientOriginalName());
        $response = $this->openAIService->transcribe($filePath, $this->availableLanguages[$this->language]);
        $this->message = [
            'duration' => $response->duration,
            'text' => $response->text,
        ];
    }

    public function render()
    {
        return view('livewire.transcribe-box.transcribe-box');
    }

    private function ensureRateLimit(): bool
    {
        $identifier = Auth::id() ?: request()->ip();
        $minuteKey = "ai:transcribe:minute:{$identifier}";

        if (RateLimiter::tooManyAttempts($minuteKey, 6)) {
            $seconds = RateLimiter::availableIn($minuteKey);
            $this->addError('file', "Per-minute transcription limit exceeded. Try again in {$seconds}s.");

            return false;
        }

        RateLimiter::hit($minuteKey, 60);

        return true;
    }
}
