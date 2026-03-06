<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Transcription Details') }}
            </h2>
            <a href="{{ route('dashboard') }}" class="btn-primary btn-md">
                {{ __('Back to Dashboard') }}
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            <!-- Transcription details -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6">
                        {{ __('Transcription Information') }}
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Created At') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $transcription->created_at->format('Y-m-d H:i:s') }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Language') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ strtoupper($transcription->language) }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Model') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $transcription->model }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Recording Length') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ gmdate('H:i:s', $transcription->duration) }} ({{ round($transcription->duration / 60, 1) }} min)
                            </p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Word Count') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ number_format($transcription->word_count) }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Character Count') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ number_format($transcription->character_count) }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Transcription Cost') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                ${{ number_format($transcription->cost, 4) }}
                            </p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Status') }}</h4>
                            <p class="mt-1 px-2 inline-flex text-xs leading-5 font-semibold rounded-full 
                                {{ $transcription->status === 'completed' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                                {{ $transcription->status }}
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            @if($audioFile)
            <!-- Audio file details -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div class="max-w-xl">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6">
                        {{ __('Audio File') }}
                    </h3>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('File Name') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $audioFile->original_name }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('MIME Type') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $audioFile->mime_type }}</p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('File Size') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ number_format($audioFile->file_size / 1024 / 1024, 2) }} MB
                            </p>
                        </div>
                        
                        <div>
                            <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400">{{ __('Extension') }}</h4>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ strtoupper($audioFile->extension) }}</p>
                        </div>
                    </div>
                    
                    @if(in_array($audioFile->extension, ['mp3', 'wav', 'mp4', 'm4a', 'mpeg', 'mpga', 'webm']))
                    <div class="mt-6">
                        <h4 class="text-sm font-medium text-gray-500 dark:text-gray-400 mb-2">{{ __('Audio Player') }}</h4>
                        <audio controls class="w-full" preload="metadata">
                            <!-- Use our dedicated audio file serving route -->
                            <source src="{{ route('audio.serve', $audioFile->id) }}" type="audio/mpeg">
                            Your browser does not support the audio player. <a href="{{ route('audio.serve', $audioFile->id) }}" download>Download file</a>
                        </audio>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Transcription text -->
            <div class="p-4 sm:p-8 bg-white dark:bg-gray-800 shadow sm:rounded-lg">
                <div>
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-6">
                        {{ __('Transcription Text') }}
                    </h3>

                    <div class="bg-gray-100 dark:bg-gray-700 rounded-lg p-4 mb-4">
                        <p class="text-sm text-gray-900 dark:text-gray-100 whitespace-pre-wrap">{{ $transcription->text }}</p>
                    </div>
                    
                    <div class="flex justify-end mt-4">
                        <button onclick="copyToClipboard()" class="btn-primary btn-md">
                            {{ __('Copy Text') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    @push('scripts')
    <script>
        function copyToClipboard() {
            const text = `{{ $transcription->text }}`;
            navigator.clipboard.writeText(text).then(function() {
                alert('Text copied to clipboard!');
            }, function(err) {
                console.error('Failed to copy text: ', err);
            });
        }
    </script>
    @endpush
</x-app-layout>
