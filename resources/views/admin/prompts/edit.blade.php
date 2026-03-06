<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            {{ __('Edit Prompt Template') }}
        </h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <form method="POST" action="{{ route('admin.prompts.update', $promptTemplate) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div>
                        <x-input-label for="name" value="Name" />
                        <x-text-input
                            id="name"
                            name="name"
                            type="text"
                            class="mt-1 block w-full"
                            :value="old('name', $promptTemplate->name)"
                            required
                        />
                        <x-input-error :messages="$errors->get('name')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="content" value="Content" />
                        <textarea
                            id="content"
                            name="content"
                            rows="12"
                            class="mt-1 block w-full rounded-lg border-gray-300"
                            required
                        >{{ old('content', $promptTemplate->content) }}</textarea>
                        <x-input-error :messages="$errors->get('content')" class="mt-2" />
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900/40">
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            <strong>Slug:</strong> {{ $promptTemplate->slug ?: '-' }}
                        </div>
                        <div class="text-sm text-gray-700 dark:text-gray-300">
                            <strong>Model:</strong> {{ $promptTemplate->model ?: '-' }}
                        </div>
                        <div class="text-sm text-gray-700 dark:text-gray-300 md:col-span-2">
                            <strong>Description:</strong> {{ $promptTemplate->description ?: '-' }}
                        </div>
                        <div class="text-sm text-gray-700 dark:text-gray-300 md:col-span-2">
                            <strong>Tools:</strong>
                            @if (is_array($promptTemplate->tools) && ! empty($promptTemplate->tools))
                                {{ implode(', ', $promptTemplate->tools) }}
                            @else
                                -
                            @endif
                        </div>
                    </div>

                    <div>
                        <input type="hidden" name="is_enabled" value="0">
                        <label class="inline-flex items-center gap-2">
                            <input
                                type="checkbox"
                                name="is_enabled"
                                value="1"
                                {{ old('is_enabled', $promptTemplate->is_enabled) ? 'checked' : '' }}
                                class="rounded border-gray-300 text-gunmetal-500 shadow-sm focus:ring-gunmetal-500"
                            >
                            <span class="text-sm text-gray-700 dark:text-gray-300">Enabled in Chat Arena</span>
                        </label>
                        <x-input-error :messages="$errors->get('is_enabled')" class="mt-2" />
                    </div>

                    <div class="flex items-center gap-3">
                        <x-primary-button>{{ __('Save') }}</x-primary-button>
                        <a href="{{ route('admin.prompts.index') }}" class="btn-muted btn-sm">
                            Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
