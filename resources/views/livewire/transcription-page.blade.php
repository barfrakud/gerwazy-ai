<div>
    <h1 class="text-2xl font-semibold mb-4">Audio Transcription</h1>

    <div class="bg-white dark:bg-gray-800 shadow-md rounded-lg p-4 mb-4">
        <!-- Model Selection -->
        <div class="mb-4">
            <label for="model-select" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                Select Transcription Model
            </label>
            <select id="model-select" wire:model.live="model"
                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                <option value="">Choose a Model</option>
                @foreach ($availableModels as $code => $details)
                    <option value="{{ $code }}">
                        {{ $details['name'] }} ({{ $details['cost_label'] }})
                    </option>
                @endforeach
            </select>
            <div class="mt-2" wire:loading.remove wire:target="model">
                @error('model')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
            @if(empty($availableModels))
                <p class="mt-2 text-sm text-red-600">No approved transcription models available. Contact an administrator.</p>
            @endif
            @if($model && isset($availableModels[$model]))
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-400">
                    {{ $availableModels[$model]['description'] }}
                </p>
            @endif
        </div>

        <!-- Language Selection -->
        <div class="mb-4">
            <label for="language-select" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                Select a Language
            </label>
            <select id="language-select" wire:model.live="language"
                class="bg-gray-50 border border-gray-300 text-gray-900 text-sm rounded-lg focus:ring-blue-500 focus:border-blue-500 block w-full p-2.5 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500">
                <option value="">Choose a Language</option>
                @foreach ($availableLanguages as $key => $value)
                    <option value="{{ $key }}">{{ $key }}</option>
                @endforeach
            </select>
            <div class="mt-2" wire:loading.remove wire:target="language">
                @error('language')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- File Upload -->
        <div class="mb-4">
            <label for="file-upload" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                Upload Audio File
            </label>
            <input wire:model.live="file"
                class="block w-full text-lg text-gray-900 border border-gray-300 rounded-lg cursor-pointer bg-gray-50 dark:text-gray-400 focus:outline-none dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400"
                id="file-upload" type="file" accept=".mp3,.mp4,.wav,.mpeg,.mpga,.m4a,.webm,.3gp,audio/*,video/mp4,video/3gpp">
            <p id="helper-text-explanation" class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                Please select an audio file (MP3, MP4, WAV, MPEG, MPGA, M4A, WEBM, 3GP) with a maximum size of 25 MB.
            </p>
            <div class="mt-2" wire:loading.remove wire:target="file">
                @error('file')
                    <p class="text-sm text-red-600">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <!-- Submit Button -->
        <div class="mt-4">
            <button wire:click="transcribe"
                class="btn-primary btn-sm mr-2 mb-2">
                <span wire:loading.remove wire:target="transcribe">Transcribe</span>
                <span wire:loading wire:target="transcribe">
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white inline" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    Processing...
                </span>
            </button>
        </div>
    </div>

    <!-- Processing Indicator -->
    <div wire:loading wire:target="transcribe" class="bg-white dark:bg-gray-800 shadow-md rounded-lg p-4 mb-4 mt-4">
        <div class="flex items-center">
            <div class="flex-shrink-0">
                <svg class="animate-spin -ml-1 mr-3 h-5 w-5 text-gunmetal-500" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
            <div>
                <h3 class="text-lg font-medium text-gray-900 dark:text-white">Transcribing your audio file</h3>
                <p class="text-sm text-gray-500 dark:text-gray-400">This may take a moment depending on the file size and model selected.</p>
                <div class="mt-3 w-full bg-gray-200 rounded-full h-2.5 dark:bg-gray-700">
                    <div class="bg-gunmetal-500 h-2.5 rounded-full animate-pulse w-full"></div>
                </div>
            </div>
        </div>
    </div>

    <!-- Transcription Results -->
    @if ($message)
        <div class="bg-white dark:bg-gray-800 shadow-md rounded-lg p-4 mb-4">
            <h2 class="text-xl font-semibold mb-4">Transcription Results</h2>
            
            <div class="mb-4">
                <label for="transcription" class="block mb-2 text-sm font-medium text-gray-900 dark:text-white">
                    Your Transcription
                </label>
                <textarea wire:model.live="message.text" id="transcription" rows="8" disabled
                    class="block p-2.5 w-full text-sm text-gray-900 bg-gray-50 rounded-lg border border-gray-300 focus:ring-blue-500 focus:border-blue-500 dark:bg-gray-700 dark:border-gray-600 dark:placeholder-gray-400 dark:text-white dark:focus:ring-blue-500 dark:focus:border-blue-500"></textarea>
            </div>
            
            <div class="text-sm">
                <p><strong>Duration:</strong> {{ round($message['duration'], 2) }} seconds</p>
                <p><strong>Model:</strong> {{ $message['model'] }} ({{ $message['model_code'] }})</p>
                <p><strong>Language:</strong> {{ $message['language_name'] }} ({{ strtoupper($message['language_code']) }})</p>
                <p><strong>Words:</strong> {{ $message['word_count'] }}</p>
                <p><strong>Characters:</strong> {{ $message['character_count'] }}</p>
                @if(! empty($message['used_fallback_conversion']))
                    <p class="mt-1 text-amber-700 dark:text-amber-400">
                        File was normalized before transcription to ensure compatibility.
                    </p>
                @endif
            </div>
        </div>
    @endif

    <!-- Cost Analysis -->
    @if ($transcriptionCost)
        <div class="bg-white dark:bg-gray-800 shadow-md rounded-lg p-4">
            <h2 class="text-xl font-semibold mb-4">Cost Analysis</h2>
            <div class="text-sm">
                <p><strong>Model:</strong> {{ $transcriptionCost['model'] }}</p>
                <p><strong>Duration:</strong> {{ $transcriptionCost['minutes'] }} minutes (rounded up)</p>
                <p><strong>Rate:</strong> ${{ number_format($transcriptionCost['rate_per_minute'], 4) }}/min</p>
                <p><strong>Estimated Cost:</strong> ${{ $transcriptionCost['cost'] }}</p>
            </div>
        </div>
    @endif
</div>
