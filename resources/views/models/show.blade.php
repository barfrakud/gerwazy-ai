<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Model Details') }}: {{ $model->name }}
            </h2>
            <div class="flex space-x-2">
                <a href="{{ route('models.edit', $model) }}" class="btn-primary btn-md">
                    {{ __('Edit') }}
                </a>
                <a href="{{ route('models.index') }}" class="btn-muted btn-md">
                    {{ __('Back to Models') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <h3 class="text-lg font-semibold mb-4">Basic Information</h3>
                            <div class="space-y-3">
                                <div>
                                    <span class="font-medium">Name:</span>
                                    <span class="ml-2">{{ $model->name }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Code:</span>
                                    <span class="ml-2">{{ $model->code }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Type:</span>
                                    <span class="ml-2">{{ $model->type }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Approved:</span>
                                    <span class="ml-2">{{ $model->is_enabled ? 'Yes' : 'No' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Available in API:</span>
                                    <span class="ml-2">{{ $model->is_available_in_api ? 'Yes' : 'No' }}</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <h3 class="text-lg font-semibold mb-4">Cost Information</h3>
                            <div class="space-y-3">
                                <div>
                                    <span class="font-medium">Input Cost:</span>
                                    <span class="ml-2">{{ $model->formatted_input_cost === 'n/a' ? 'n/a' : $model->formatted_input_cost . '/1M' }}</span>
                                </div>
                                <div>
                                    <span class="font-medium">Output Cost:</span>
                                    <span class="ml-2">{{ $model->formatted_output_cost === 'n/a' ? 'n/a' : $model->formatted_output_cost . '/1M' }}</span>
                                </div>
                                
                                @if($model->isChatModel() && $model->cached_input_cost)
                                <div>
                                    <span class="font-medium">Cached Input Cost:</span>
                                    <span class="ml-2">{{ $model->formatted_cached_input_cost === 'n/a' ? 'n/a' : $model->formatted_cached_input_cost . '/1M' }}</span>
                                </div>
                                @endif
                                
                                @if($model->isTranscriptionModel() && $model->audio_tokens_cost)
                                <div>
                                    <span class="font-medium">Audio Tokens Cost:</span>
                                    <span class="ml-2">{{ $model->formatted_audio_tokens_cost === 'n/a' ? 'n/a' : $model->formatted_audio_tokens_cost . '/1M' }}</span>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    @if($model->purpose)
                    <div class="mt-6">
                        <h3 class="text-lg font-semibold mb-2">Purpose</h3>
                        <div class="bg-gray-100 dark:bg-gray-700 p-4 rounded-md">
                            {{ $model->purpose }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
