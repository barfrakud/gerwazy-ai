<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Edit Model') }}: {{ $model->name }}
        </h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    <form method="POST" action="{{ route('models.update', $model) }}" class="space-y-6">
                        @csrf
                        @method('PUT')

                        <!-- Common Fields -->
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <div>
                                <x-input-label for="name" :value="__('Name')" />
                                <x-text-input id="name" class="block mt-1 w-full" type="text" name="name" :value="old('name', $model->name)" required autofocus />
                                <x-input-error :messages="$errors->get('name')" class="mt-2" />
                            </div>

                            <div>
                                <x-input-label for="code" :value="__('Code')" />
                                <x-text-input id="code" class="block mt-1 w-full" type="text" name="code" :value="old('code', $model->code)" required />
                                <x-input-error :messages="$errors->get('code')" class="mt-2" />
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">This is the model identifier used by the API (e.g., gpt-4o)</p>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="type" :value="__('Type')" />
                            <select id="type" name="type" class="border-silver-600 dark:border-gunmetal-600 dark:bg-gray-900 dark:text-gray-300 focus:border-gunmetal-500 dark:focus:border-gunmetal-400 focus:ring-gunmetal-500 dark:focus:ring-gunmetal-400 rounded-md shadow-sm block mt-1 w-full" required>
                                <option value="">Select a type</option>
                                <option value="Chat" {{ (old('type', $model->type) == 'Chat') ? 'selected' : '' }}>Chat</option>
                                <option value="Transcription" {{ (old('type', $model->type) == 'Transcription') ? 'selected' : '' }}>Transcription</option>
                                <option value="Video" {{ (old('type', $model->type) == 'Video') ? 'selected' : '' }}>Video</option>
                                <option value="Image" {{ (old('type', $model->type) == 'Image') ? 'selected' : '' }}>Image</option>
                                <option value="Audio" {{ (old('type', $model->type) == 'Audio') ? 'selected' : '' }}>Audio</option>
                                <option value="Embedding" {{ (old('type', $model->type) == 'Embedding') ? 'selected' : '' }}>Embedding</option>
                                <option value="Moderation" {{ (old('type', $model->type) == 'Moderation') ? 'selected' : '' }}>Moderation</option>
                                <option value="Other" {{ (old('type', $model->type) == 'Other') ? 'selected' : '' }}>Other</option>
                            </select>
                            <x-input-error :messages="$errors->get('type')" class="mt-2" />
                        </div>

                        <div class="flex items-center gap-2">
                            <input type="hidden" name="is_enabled" value="0">
                            <input id="is_enabled" type="checkbox" name="is_enabled" value="1" class="rounded border-gray-300 text-gunmetal-500 focus:ring-gunmetal-500" {{ old('is_enabled', $model->is_enabled) ? 'checked' : '' }}>
                            <label for="is_enabled" class="text-sm text-gray-700 dark:text-gray-300">
                                Approve model for end-user selection
                            </label>
                        </div>

                        <!-- Cost Fields -->
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div>
                                <x-input-label for="input_cost" :value="__('Input Cost ($ per million tokens)')" />
                                <x-text-input id="input_cost" class="block mt-1 w-full" type="number" name="input_cost" :value="old('input_cost', $model->input_cost)" step="0.01" min="0" required />
                                <x-input-error :messages="$errors->get('input_cost')" class="mt-2" />
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Enter the cost per million tokens (e.g., 2.50 for $2.50)</p>
                            </div>

                            <div>
                                <x-input-label for="output_cost" :value="__('Output Cost ($ per million tokens)')" />
                                <x-text-input id="output_cost" class="block mt-1 w-full" type="number" name="output_cost" :value="old('output_cost', $model->output_cost)" step="0.01" min="0" required />
                                <x-input-error :messages="$errors->get('output_cost')" class="mt-2" />
                                <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Enter the cost per million tokens (e.g., 10.00 for $10.00)</p>
                            </div>
                        </div>

                        <!-- Conditional Fields -->
                        <div id="chat-fields" class="{{ $model->type !== 'Chat' ? 'hidden' : '' }}">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <x-input-label for="cached_input_cost" :value="__('Cached Input Cost ($ per million tokens)')" />
                                    <x-text-input id="cached_input_cost" class="block mt-1 w-full" type="number" name="cached_input_cost" :value="old('cached_input_cost', $model->cached_input_cost)" step="0.01" min="0" />
                                    <x-input-error :messages="$errors->get('cached_input_cost')" class="mt-2" />
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Enter the cost per million tokens (e.g., 1.25 for $1.25)</p>
                                </div>
                            </div>
                        </div>

                        <div id="transcription-fields" class="{{ $model->type !== 'Transcription' ? 'hidden' : '' }}">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                                <div>
                                    <x-input-label for="audio_tokens_cost" :value="__('Audio Tokens Cost ($ per million tokens)')" />
                                    <x-text-input id="audio_tokens_cost" class="block mt-1 w-full" type="number" name="audio_tokens_cost" :value="old('audio_tokens_cost', $model->audio_tokens_cost)" step="0.01" min="0" />
                                    <x-input-error :messages="$errors->get('audio_tokens_cost')" class="mt-2" />
                                    <p class="text-sm text-gray-500 dark:text-gray-400 mt-1">Enter the cost per million tokens (e.g., 3.00 for $3.00)</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <x-input-label for="purpose" :value="__('Purpose')" />
                            <textarea id="purpose" name="purpose" rows="4" class="border-silver-600 dark:border-gunmetal-600 dark:bg-gray-900 dark:text-gray-300 focus:border-gunmetal-500 dark:focus:border-gunmetal-400 focus:ring-gunmetal-500 dark:focus:ring-gunmetal-400 rounded-md shadow-sm block mt-1 w-full">{{ old('purpose', $model->purpose) }}</textarea>
                            <x-input-error :messages="$errors->get('purpose')" class="mt-2" />
                        </div>

                        <div class="flex items-center justify-end mt-4">
                            <a href="{{ route('models.index') }}" class="btn-muted btn-md mr-2">
                                {{ __('Cancel') }}
                            </a>
                            <x-primary-button>
                                {{ __('Update Model') }}
                            </x-primary-button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const typeSelect = document.getElementById('type');
            const chatFields = document.getElementById('chat-fields');
            const transcriptionFields = document.getElementById('transcription-fields');

            function updateFields() {
                if (typeSelect.value === 'Chat') {
                    chatFields.classList.remove('hidden');
                    transcriptionFields.classList.add('hidden');
                } else if (typeSelect.value === 'Transcription') {
                    chatFields.classList.add('hidden');
                    transcriptionFields.classList.remove('hidden');
                } else {
                    chatFields.classList.add('hidden');
                    transcriptionFields.classList.add('hidden');
                }
            }

            typeSelect.addEventListener('change', updateFields);
            
            // Initialize fields based on initial value
            updateFields();
        });
    </script>
</x-app-layout>
