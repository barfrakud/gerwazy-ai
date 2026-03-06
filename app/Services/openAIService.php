<?php

namespace App\Services;

use App\Models\AIModel;
use App\Models\PromptTemplate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use OpenAI\Exceptions\ErrorException;
use OpenAI\Laravel\Facades\OpenAI;
use Symfony\Component\Process\Process;
use Throwable;

class openAIService
{
    private ?bool $ffmpegAvailable = null;

    private ?bool $ffprobeAvailable = null;

    public function transcribe(string $filePath, string $language, string $model = 'gpt-4o-mini-transcribe'): object
    {
        if (! Storage::exists($filePath)) {
            throw new \RuntimeException("Uploaded file does not exist: {$filePath}");
        }

        if (! preg_match('/^[a-z]{2}([_-][a-z]{2})?$/i', $language)) {
            throw new \InvalidArgumentException('Provided language code is invalid.');
        }

        $this->assertApprovedTranscriptionModel($model);

        $fullPath = Storage::path($filePath);
        $fileInfo = [
            'path' => $fullPath,
            'size' => @filesize($fullPath) ?: 0,
            'mime' => @mime_content_type($fullPath) ?: null,
            'extension' => Str::lower(pathinfo($fullPath, PATHINFO_EXTENSION)),
            'model' => $model,
            'language' => $language,
        ];

        Log::info('Transcription attempt started.', $fileInfo);

        try {
            ['response' => $response, 'used_fallback_conversion' => $usedFallbackConversion] = $this->performTranscriptionWithCompatibilityFallback(
                $fullPath,
                $language,
                $model
            );

            $transcriptionText = $response->text ?? '';
            $wordCount = str_word_count($transcriptionText);
            $charCount = strlen($transcriptionText);
            $ratesPerMinute = $this->approvedTranscriptionRatesPerMinute();

            $durationInSeconds = (float) ($response->duration ?? 0);
            if ($durationInSeconds <= 0) {
                $durationInSeconds = $this->probeAudioDuration($fullPath) ?? 0.0;
            }

            $ratePerMinute = $ratesPerMinute[$model] ?? 0.0;
            $estimatedCostInUSD = (ceil($durationInSeconds / 60) * $ratePerMinute);

            $stats = [
                'model' => $model,
                'language' => $language,
                'word_count' => $wordCount,
                'character_count' => $charCount,
                'duration_seconds' => round($durationInSeconds, 2),
                'estimated_cost_usd' => round($estimatedCostInUSD, 4),
                'used_fallback_conversion' => $usedFallbackConversion,
            ];

            Log::info('Transcription completed successfully.', $stats);

            $responseData = [
                'text' => $response->text,
                'duration' => $durationInSeconds,
                'word_count' => $wordCount,
                'character_count' => $charCount,
                'model' => $model,
                'language' => $language,
                'used_fallback_conversion' => $usedFallbackConversion,
                'stats' => $stats,
            ];

            return (object) $responseData;
        } catch (Throwable $exception) {
            Log::error('Transcription failed.', [
                'message' => $exception->getMessage(),
                'file_info' => $fileInfo,
            ]);

            throw $exception;
        }
    }

    private function assertApprovedTranscriptionModel(string $model): void
    {
        $approvedModelExists = AIModel::query()
            ->approved()
            ->transcription()
            ->where('code', $model)
            ->exists();

        if (! $approvedModelExists) {
            throw new \InvalidArgumentException('Selected transcription model is not approved for usage.');
        }
    }

    private function performTranscriptionWithCompatibilityFallback(string $fullPath, string $language, string $model): array
    {
        try {
            return [
                'response' => $this->requestTranscription($fullPath, $language, $model),
                'used_fallback_conversion' => false,
            ];
        } catch (Throwable $exception) {
            if (! $this->shouldRetryWithWavFallback($exception, $fullPath)) {
                throw $exception;
            }

            $normalizedPath = $this->normalizeToWav($fullPath);

            try {
                Log::warning('Retrying transcription with WAV fallback conversion.', [
                    'source_path' => $fullPath,
                    'normalized_path' => $normalizedPath,
                    'model' => $model,
                ]);

                return [
                    'response' => $this->requestTranscription($normalizedPath, $language, $model),
                    'used_fallback_conversion' => true,
                ];
            } finally {
                if (is_file($normalizedPath)) {
                    @unlink($normalizedPath);
                }
            }
        }
    }

    private function requestTranscription(string $absolutePath, string $language, string $model): object
    {
        $fileHandle = fopen($absolutePath, 'rb');

        if ($fileHandle === false) {
            throw new \RuntimeException('Unable to read uploaded audio file.');
        }

        try {
            return OpenAI::audio()->transcribe([
                'model' => $model,
                'file' => $fileHandle,
                'language' => $language,
                'response_format' => 'json',
            ]);
        } finally {
            if (is_resource($fileHandle)) {
                fclose($fileHandle);
            }
        }
    }

    private function shouldRetryWithWavFallback(Throwable $exception, string $fullPath): bool
    {
        if (! $this->isFfmpegAvailable()) {
            return false;
        }

        $extension = Str::lower(pathinfo($fullPath, PATHINFO_EXTENSION));
        if (! in_array($extension, ['m4a', 'mp4', 'aac', '3gp'], true)) {
            return false;
        }

        $message = Str::lower($exception->getMessage());

        return str_contains($message, 'invalid file format')
            || str_contains($message, 'unsupported audio format')
            || str_contains($message, 'audio file could not be decoded')
            || str_contains($message, 'could not decode')
            || str_contains($message, 'unrecognized file format');
    }

    private function normalizeToWav(string $sourcePath): string
    {
        $directory = storage_path('app/audio/normalized');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $targetPath = $directory.'/'.pathinfo($sourcePath, PATHINFO_FILENAME).'_'.Str::uuid().'.wav';

        $process = new Process([
            'ffmpeg',
            '-y',
            '-i',
            $sourcePath,
            '-vn',
            '-ac',
            '1',
            '-ar',
            '16000',
            '-c:a',
            'pcm_s16le',
            $targetPath,
        ]);
        $process->setTimeout(120);
        $process->run();

        if (! $process->isSuccessful() || ! is_file($targetPath)) {
            throw new \RuntimeException('Unable to normalize uploaded audio file for transcription.');
        }

        return $targetPath;
    }

    private function probeAudioDuration(string $fullPath): ?float
    {
        if (! $this->isFfprobeAvailable()) {
            return null;
        }

        $process = new Process([
            'ffprobe',
            '-v',
            'error',
            '-show_entries',
            'format=duration',
            '-of',
            'default=noprint_wrappers=1:nokey=1',
            $fullPath,
        ]);
        $process->setTimeout(20);
        $process->run();

        if (! $process->isSuccessful()) {
            return null;
        }

        $duration = (float) trim($process->getOutput());

        return $duration > 0 ? $duration : null;
    }

    private function isFfmpegAvailable(): bool
    {
        if ($this->ffmpegAvailable !== null) {
            return $this->ffmpegAvailable;
        }

        $process = new Process(['ffmpeg', '-version']);
        $process->setTimeout(3);
        $process->run();

        $this->ffmpegAvailable = $process->isSuccessful();

        return $this->ffmpegAvailable;
    }

    private function isFfprobeAvailable(): bool
    {
        if ($this->ffprobeAvailable !== null) {
            return $this->ffprobeAvailable;
        }

        $process = new Process(['ffprobe', '-version']);
        $process->setTimeout(3);
        $process->run();

        $this->ffprobeAvailable = $process->isSuccessful();

        return $this->ffprobeAvailable;
    }

    public function ask($chatBoxModel, $chatBoxMaxTokens = null, $chatBoxTemperature = null, $transactions = [])
    {
        $isApprovedChatModel = AIModel::query()
            ->approved()
            ->chat()
            ->where('code', $chatBoxModel)
            ->exists();

        if (! $isApprovedChatModel) {
            throw new \InvalidArgumentException('Selected chat model is not approved for usage.');
        }

        $parameters = [
            'model' => $chatBoxModel,
            'messages' => $transactions,
        ];

        if ($chatBoxMaxTokens !== null) {
            $parameters['max_tokens'] = (int) $chatBoxMaxTokens;
        }

        if ($chatBoxTemperature !== null) {
            $parameters['temperature'] = (float) $chatBoxTemperature;
        }

        $lastException = null;

        for ($attempt = 0; $attempt < 3; $attempt++) {
            try {
                return OpenAI::chat()->create($parameters);
            } catch (ErrorException $exception) {
                $lastException = $exception;

                if ($this->shouldRetryWithMaxCompletionTokens($exception, $parameters)) {
                    unset($parameters['max_tokens']);
                    $parameters['max_completion_tokens'] = (int) $chatBoxMaxTokens;

                    continue;
                }

                if ($this->shouldRetryWithoutTemperature($exception, $parameters)) {
                    unset($parameters['temperature']);

                    continue;
                }

                throw $exception;
            }
        }

        throw $lastException ?? new \RuntimeException('OpenAI chat request failed after retries.');
    }

    private function shouldRetryWithMaxCompletionTokens(ErrorException $exception, array $parameters): bool
    {
        if ($exception->getStatusCode() !== 400) {
            return false;
        }

        if (! array_key_exists('max_tokens', $parameters) || array_key_exists('max_completion_tokens', $parameters)) {
            return false;
        }

        $errorCode = Str::lower((string) $exception->getErrorCode());
        $message = Str::lower($exception->getErrorMessage());

        if ($errorCode === 'unsupported_parameter' && str_contains($message, 'max_tokens')) {
            return true;
        }

        return str_contains($message, 'max_tokens')
            && str_contains($message, 'max_completion_tokens');
    }

    private function shouldRetryWithoutTemperature(ErrorException $exception, array $parameters): bool
    {
        if ($exception->getStatusCode() !== 400) {
            return false;
        }

        if (! array_key_exists('temperature', $parameters)) {
            return false;
        }

        $errorCode = Str::lower((string) $exception->getErrorCode());
        $message = Str::lower($exception->getErrorMessage());

        if (! str_contains($message, 'temperature')) {
            return false;
        }

        return $errorCode === 'unsupported_value'
            || $errorCode === 'unsupported_parameter'
            || str_contains($message, 'only the default')
            || str_contains($message, 'does not support');
    }

    public function availableGPTModels()
    {
        $models = AIModel::query()
            ->approved()
            ->chat()
            ->orderBy('name')
            ->get();

        $modelArray = [];
        foreach ($models as $model) {
            $parts = [$model->name];

            if ($model->input_cost > 0 || $model->output_cost > 0) {
                $parts[] = sprintf(
                    '(in: %s, out: %s /1M)',
                    $model->formatted_input_cost,
                    $model->formatted_output_cost
                );
            }

            $modelArray[$model->code] = implode(' ', $parts);
        }

        return $modelArray;
    }

    public function availableGPTRoles()
    {
        return PromptTemplate::query()
            ->enabled()
            ->orderBy('name')
            ->pluck('content', 'name')
            ->all();
    }

    public function fetchExternalPromptLibrary(): array
    {
        $remotePrompts = $this->fetchRemotePromptLibrary();

        if (! empty($remotePrompts)) {
            return $remotePrompts;
        }

        $fallbackPrompts = $this->loadFallbackPromptLibrary();

        if (! empty($fallbackPrompts)) {
            return $fallbackPrompts;
        }

        return [];
    }

    public function availableTranscriptionModels()
    {
        $dbModels = AIModel::query()
            ->approved()
            ->transcription()
            ->orderBy('name')
            ->get();

        $models = [];
        foreach ($dbModels as $model) {
            // Convert from per-token cost to per-minute cost (approximation)
            $costPerMinute = $model->audio_tokens_cost ? $model->audio_tokens_cost * 200 : 0.0; // Rough estimate: 200 tokens per minute

            $models[$model->code] = [
                'name' => $model->name,
                'id' => $model->code,
                'description' => $model->purpose ?: 'Transcription model',
                'cost_per_minute' => $costPerMinute,
                'cost_label' => $costPerMinute > 0 ? '$'.number_format($costPerMinute, 4).'/min' : 'n/a',
            ];
        }

        return $models;
    }

    public function syncModelsFromOpenAI(): array
    {
        try {
            $openAiModelIds = $this->fetchOpenAIModelIds();
        } catch (\Throwable $exception) {
            Log::warning('Models sync failed while fetching OpenAI models', [
                'message' => $exception->getMessage(),
            ]);

            return [
                'success' => false,
                'message' => 'Failed to fetch models from OpenAI API.',
                'created' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'disabled' => 0,
                'total' => 0,
            ];
        }

        if (empty($openAiModelIds)) {
            return [
                'success' => false,
                'message' => 'OpenAI API returned an empty model list.',
                'created' => 0,
                'updated' => 0,
                'unchanged' => 0,
                'disabled' => 0,
                'total' => 0,
            ];
        }

        $pricingCatalog = $this->modelPricingCatalog();
        $now = now();
        $created = 0;
        $updated = 0;
        $unchanged = 0;

        foreach ($openAiModelIds as $modelId) {
            $pricing = $pricingCatalog[$modelId] ?? [];
            $detectedType = $this->detectModelType($modelId);

            $model = AIModel::query()->firstOrNew(['code' => $modelId]);
            $isNew = ! $model->exists;
            $resolvedType = $this->resolveSyncedModelType($pricing, $model, $detectedType);

            $model->fill([
                'name' => (string) ($pricing['name'] ?? $model->name ?: $modelId),
                'type' => $resolvedType,
                'input_cost' => (float) ($pricing['input_cost'] ?? $model->input_cost ?? 0),
                'cached_input_cost' => $pricing['cached_input_cost'] ?? $model->cached_input_cost,
                'output_cost' => (float) ($pricing['output_cost'] ?? $model->output_cost ?? 0),
                'audio_tokens_cost' => $pricing['audio_tokens_cost'] ?? $model->audio_tokens_cost,
                'purpose' => (string) ($pricing['purpose'] ?? $model->purpose ?? 'Imported from OpenAI API'),
                'is_from_openai' => true,
                'is_available_in_api' => true,
            ]);

            if ($isNew) {
                // New API models require explicit admin approval before end-user usage.
                $model->is_enabled = false;
            }

            if ($isNew) {
                $model->save();
                AIModel::query()
                    ->whereKey($model->id)
                    ->update(['last_synced_at' => $now]);
                $created++;

                continue;
            }

            if ($model->isDirty()) {
                $model->save();
                $updated++;
            } else {
                $unchanged++;
            }

            AIModel::query()
                ->whereKey($model->id)
                ->update(['last_synced_at' => $now]);
        }

        $disabled = AIModel::query()
            ->where('is_from_openai', true)
            ->where('is_available_in_api', true)
            ->whereNotIn('code', $openAiModelIds)
            ->update([
                'is_available_in_api' => false,
                'is_enabled' => false,
                'last_synced_at' => $now,
            ]);

        return [
            'success' => true,
            'message' => null,
            'created' => $created,
            'updated' => $updated,
            'unchanged' => $unchanged,
            'disabled' => $disabled,
            'total' => count($openAiModelIds),
        ];
    }

    public function fetchOpenAIModelIds(): array
    {
        $response = OpenAI::models()->list();
        $models = $response->data ?? [];

        $ids = [];

        foreach ($models as $model) {
            $id = is_array($model)
                ? ($model['id'] ?? null)
                : ($model->id ?? null);

            if (is_string($id) && $id !== '') {
                $ids[] = $id;
            }
        }

        $ids = array_values(array_unique($ids));
        sort($ids, SORT_STRING);

        return $ids;
    }

    public function modelPricingCatalog(): array
    {
        $catalog = config('gerwazy.model_pricing_catalog', []);
        $remoteUrl = trim((string) config('gerwazy.models_pricing_url', ''));

        if ($remoteUrl === '') {
            return is_array($catalog) ? $catalog : [];
        }

        try {
            $response = Http::timeout(6)
                ->retry(2, 250)
                ->get($remoteUrl);

            if (! $response->successful()) {
                return is_array($catalog) ? $catalog : [];
            }

            $payload = $response->json();

            if (! is_array($payload)) {
                return is_array($catalog) ? $catalog : [];
            }

            return $payload;
        } catch (\Throwable $exception) {
            Log::warning('Pricing catalog fetch failed', [
                'message' => $exception->getMessage(),
            ]);

            return is_array($catalog) ? $catalog : [];
        }
    }

    private function detectModelType(string $modelId): string
    {
        $normalized = Str::lower($modelId);

        if (str_contains($normalized, 'transcribe') || str_contains($normalized, 'whisper')) {
            return 'Transcription';
        }

        if (str_contains($normalized, 'sora') || str_contains($normalized, 'video')) {
            return 'Video';
        }

        if (str_contains($normalized, 'embedding')) {
            return 'Embedding';
        }

        if (str_contains($normalized, 'moderation')) {
            return 'Moderation';
        }

        if (str_contains($normalized, 'dall-e') || str_contains($normalized, 'image')) {
            return 'Image';
        }

        if (
            str_contains($normalized, 'audio')
            || str_contains($normalized, 'tts')
            || str_contains($normalized, 'realtime')
        ) {
            return 'Audio';
        }

        return 'Chat';
    }

    private function approvedTranscriptionRatesPerMinute(): array
    {
        $models = AIModel::query()
            ->approved()
            ->transcription()
            ->get(['code', 'audio_tokens_cost']);

        $rates = [];

        foreach ($models as $model) {
            $rates[$model->code] = $model->audio_tokens_cost
                ? round((float) $model->audio_tokens_cost * 200, 4)
                : 0.0;
        }

        return $rates;
    }

    private function resolveSyncedModelType(array $pricing, AIModel $model, string $detectedType): string
    {
        $configuredType = $pricing['type'] ?? null;
        if (is_string($configuredType) && $configuredType !== '') {
            return $configuredType;
        }

        if ($model->exists && ! $model->is_from_openai) {
            return (string) $model->type;
        }

        return $detectedType;
    }

    private function fetchRemotePromptLibrary(): array
    {
        try {
            $promptLibraryUrl = (string) config('gerwazy.prompts_library_url');

            if ($promptLibraryUrl === '') {
                return [];
            }

            $response = Http::timeout(5)
                ->retry(2, 250)
                ->get($promptLibraryUrl);

            if (! $response->successful()) {
                Log::warning('Prompt library fetch failed', [
                    'status' => $response->status(),
                ]);

                return [];
            }

            return $this->parsePromptCsv($response->body());
        } catch (\Throwable $exception) {
            Log::warning('Prompt library fetch exception', [
                'message' => $exception->getMessage(),
            ]);

            return [];
        }
    }

    private function loadFallbackPromptLibrary(): array
    {
        $fallbackPath = resource_path('data/prompt-library-fallback.csv');

        if (! is_file($fallbackPath)) {
            return [];
        }

        $contents = file_get_contents($fallbackPath);

        if ($contents === false) {
            return [];
        }

        return $this->parsePromptCsv($contents);
    }

    private function parsePromptCsv(string $csvString): array
    {
        if (trim($csvString) === '') {
            return [];
        }

        $prompts = [];
        $stream = fopen('php://temp', 'r+');

        if ($stream === false) {
            return [];
        }

        fwrite($stream, $csvString);
        rewind($stream);

        $isFirstRow = true;

        while (($values = fgetcsv($stream, 0, ',', '"', '')) !== false) {
            if ($values === [null] || ! isset($values[0], $values[1])) {
                continue;
            }

            $promptName = trim((string) $values[0], " \t\n\r\0\x0B\"'");
            $promptDescription = trim((string) $values[1], " \t\n\r\0\x0B\"'");

            if ($isFirstRow && in_array(strtolower(ltrim($promptName, "\xEF\xBB\xBF")), ['act', 'prompt', 'role'], true)) {
                $isFirstRow = false;

                continue;
            }

            $isFirstRow = false;

            if ($promptName === '' || $promptDescription === '') {
                continue;
            }

            if (strtoupper($promptDescription) === 'FALSE') {
                continue;
            }

            $prompts[$promptName] = $promptDescription;
        }

        fclose($stream);

        return $prompts;
    }
}
