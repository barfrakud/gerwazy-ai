<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-4">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                {{ __('Prompt Templates') }}
            </h2>
            <a
                href="{{ route('admin.settings.edit') }}"
                class="btn-muted btn-sm"
            >
                Back to Settings
            </a>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @if (session('status'))
                <div class="p-4 bg-green-100 border border-green-200 text-green-800 rounded-lg">
                    {{ session('status') }}
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="text-sm text-gray-600 dark:text-gray-300">
                        Enabled: <strong>{{ $enabledCount }}</strong> / Total: <strong>{{ $totalCount }}</strong>
                    </div>

                    <form method="POST" action="{{ route('admin.prompts.import') }}">
                        @csrf
                        <x-primary-button>
                            {{ __('Import from prompts.chat') }}
                        </x-primary-button>
                    </form>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 shadow-sm sm:rounded-lg p-6 space-y-4">
                <form method="GET" action="{{ route('admin.prompts.index') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3">
                    <div class="md:col-span-2">
                        <x-input-label for="q" value="Search" />
                        <x-text-input id="q" name="q" type="text" class="mt-1 block w-full" :value="$search" placeholder="Search name, slug, description or content..." />
                    </div>
                    <div>
                        <x-input-label for="status" value="Status" />
                        <select id="status" name="status" class="mt-1 block w-full rounded-lg border-gray-300">
                            <option value="">All</option>
                            <option value="enabled" {{ $status === 'enabled' ? 'selected' : '' }}>Enabled</option>
                            <option value="disabled" {{ $status === 'disabled' ? 'selected' : '' }}>Disabled</option>
                        </select>
                    </div>
                    <div class="flex items-end gap-2">
                        <x-primary-button>{{ __('Filter') }}</x-primary-button>
                        <a href="{{ route('admin.prompts.index') }}" class="btn-muted btn-sm">
                            Reset
                        </a>
                    </div>
                </form>

                <div class="overflow-x-auto">
                    <table class="min-w-full text-sm text-left">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700 text-gray-600 dark:text-gray-300">
                                <th class="py-2 pr-4">Name</th>
                                <th class="py-2 pr-4">Description</th>
                                <th class="py-2 pr-4">Meta</th>
                                <th class="py-2 pr-4">Tools</th>
                                <th class="py-2 pr-4">Prompt</th>
                                <th class="py-2 pr-4">Status</th>
                                <th class="py-2">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($promptTemplates as $prompt)
                                <tr class="border-b border-gray-100 dark:border-gray-700 text-gray-800 dark:text-gray-100">
                                    <td class="py-2 pr-4 align-top">
                                        <div class="font-medium">{{ $prompt->name }}</div>
                                        <div class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $prompt->slug ?: '-' }}
                                        </div>
                                    </td>
                                    <td class="py-2 pr-4 text-xs text-gray-600 dark:text-gray-300 align-top">
                                        {{ \Illuminate\Support\Str::limit($prompt->description ?: '-', 220) }}
                                    </td>
                                    <td class="py-2 pr-4 text-xs text-gray-600 dark:text-gray-300 align-top">
                                        <div>model: {{ $prompt->model ?: '-' }}</div>
                                        <div class="mt-1">color: {{ $prompt->color ?: '-' }}</div>
                                        <div class="mt-1">permission: {{ $prompt->permission_mode ?: '-' }}</div>
                                    </td>
                                    <td class="py-2 pr-4 text-xs text-gray-600 dark:text-gray-300 align-top">
                                        @if (is_array($prompt->tools) && ! empty($prompt->tools))
                                            {{ \Illuminate\Support\Str::limit(implode(', ', $prompt->tools), 120) }}
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="py-2 pr-4 text-xs text-gray-500 dark:text-gray-400 align-top">
                                        {{ \Illuminate\Support\Str::limit($prompt->content, 180) }}
                                    </td>
                                    <td class="py-2 pr-4 align-top">
                                        <span class="px-2 py-1 rounded text-xs {{ $prompt->is_enabled ? 'bg-green-100 text-green-800' : 'bg-gray-200 text-gray-700' }}">
                                            {{ $prompt->is_enabled ? 'enabled' : 'disabled' }}
                                        </span>
                                    </td>
                                    <td class="py-2 align-top">
                                        <div class="flex flex-wrap gap-2">
                                            <a
                                                href="{{ route('admin.prompts.edit', $prompt) }}"
                                                class="btn-secondary btn-xs"
                                            >
                                                Edit
                                            </a>

                                            <form method="POST" action="{{ route('admin.prompts.toggle', $prompt) }}">
                                                @csrf
                                                @method('PATCH')
                                                <button
                                                    type="submit"
                                                    class="{{ $prompt->is_enabled ? 'btn-danger' : 'btn-primary' }} btn-xs"
                                                >
                                                    {{ $prompt->is_enabled ? 'Disable' : 'Enable' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-6 text-center text-sm text-gray-500 dark:text-gray-400">
                                        No prompt templates yet. Use "Import from prompts.chat".
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <div>
                    {{ $promptTemplates->links() }}
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
