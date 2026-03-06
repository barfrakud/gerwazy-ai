<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center gap-4 flex-wrap">
            <div>
                <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                    {{ __('Models') }}
                </h2>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">
                    Total: {{ $totalCount }}, Chat approved: {{ $chatApprovedCount }}, Transcription approved: {{ $transcriptionApprovedCount }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a href="{{ route('admin.openai.diagnostics') }}" class="btn-muted btn-sm">
                    {{ __('OpenAI Diagnostics') }}
                </a>

                <form method="POST" action="{{ route('models.sync') }}">
                    @csrf
                    <button type="submit" class="btn-primary btn-sm">
                        {{ __('Sync With OpenAI') }}
                    </button>
                </form>

                <a href="{{ route('models.create') }}" class="btn-secondary btn-sm">
                    {{ __('Add Manual Model') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            @if (session('success'))
                <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded" role="alert">
                    <span class="block sm:inline">{{ session('success') }}</span>
                </div>
            @endif

            @if (session('error'))
                <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded" role="alert">
                    <span class="block sm:inline">{{ session('error') }}</span>
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900 dark:text-gray-100">
                    @php($modelsOnPage = collect($models->items()))

                    <form method="GET" action="{{ route('models.index') }}" class="mb-6">
                        <div class="flex flex-col md:flex-row gap-3">
                            <div class="md:flex-1">
                                <label for="q" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Search models</label>
                                <input
                                    id="q"
                                    type="text"
                                    name="q"
                                    value="{{ $search }}"
                                    placeholder="Search by name, code, type or description..."
                                    class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 focus:ring-indigo-500"
                                >
                            </div>
                            <input type="hidden" name="status" value="{{ $status }}">

                            <div class="md:self-end flex gap-2">
                                <button type="submit" class="btn-primary btn-sm">
                                    Search
                                </button>
                                <a href="{{ route('models.index', $status !== '' ? ['status' => $status] : []) }}" class="btn-muted btn-sm">
                                    Clear Search
                                </a>
                            </div>
                        </div>
                    </form>

                    <div class="mb-4 flex items-center gap-2">
                        <span class="text-sm font-medium text-gray-700 dark:text-gray-300 mr-2">Status:</span>
                        <a href="{{ route('models.index', array_filter(['q' => $search])) }}"
                            class="{{ $status === '' ? 'btn-primary' : 'btn-muted' }} btn-xs font-semibold uppercase tracking-widest">
                            All
                        </a>
                        <a href="{{ route('models.index', array_filter(['q' => $search, 'status' => 'enabled'])) }}"
                            class="{{ $status === 'enabled' ? 'btn-secondary' : 'btn-muted' }} btn-xs font-semibold uppercase tracking-widest">
                            Enabled
                        </a>
                        <a href="{{ route('models.index', array_filter(['q' => $search, 'status' => 'disabled'])) }}"
                            class="{{ $status === 'disabled' ? 'btn-danger' : 'btn-muted' }} btn-xs font-semibold uppercase tracking-widest">
                            Disabled
                        </a>
                    </div>

                    <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">
                        Showing {{ $modelsOnPage->count() }} of {{ $filteredCount }} model(s){{ $search !== '' ? " for query '{$search}'" : '' }}.
                    </p>

                    <div class="border border-gray-200 dark:border-gray-700 rounded-lg w-full">
                        <div class="h-[560px] overflow-x-auto overflow-y-scroll" style="scrollbar-gutter: stable;">
                            <table class="min-w-full w-full table-fixed divide-y divide-gray-200 dark:divide-gray-700 text-sm">
                            <thead class="bg-gray-50 dark:bg-gray-900/40">
                                <tr>
                                    <th class="w-[24%] px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Name</th>
                                    <th class="w-[18%] px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Code</th>
                                    <th class="w-[12%] px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Model Type</th>
                                    <th class="w-[16%] px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Status</th>
                                    <th class="w-[18%] px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Costs</th>
                                    <th class="w-[12%] px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 [&>tr]:h-[88px]">
                                @forelse ($modelsOnPage as $model)
                                    <tr class="align-middle">
                                        <td class="px-4 py-3">
                                            <div class="font-semibold text-gray-900 dark:text-gray-100 truncate" title="{{ $model->name }}">{{ $model->name }}</div>
                                            @if ($model->purpose)
                                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400 min-h-[1rem] truncate" title="{{ $model->purpose }}">
                                                    {{ \Illuminate\Support\Str::limit($model->purpose, 120) }}
                                                </div>
                                            @else
                                                <div class="mt-1 text-xs text-gray-500 dark:text-gray-400 min-h-[1rem]">&nbsp;</div>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                            <div class="truncate" title="{{ $model->code }}">{{ $model->code }}</div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex whitespace-nowrap px-2 py-1 rounded text-xs
                                                @if($model->type === 'Chat') bg-indigo-100 text-indigo-700
                                                @elseif($model->type === 'Transcription') bg-cyan-100 text-cyan-700
                                                @elseif($model->type === 'Video') bg-orange-100 text-orange-700
                                                @elseif($model->type === 'Image') bg-pink-100 text-pink-700
                                                @elseif($model->type === 'Audio') bg-emerald-100 text-emerald-700
                                                @elseif($model->type === 'Embedding') bg-violet-100 text-violet-700
                                                @elseif($model->type === 'Moderation') bg-amber-100 text-amber-700
                                                @else bg-gray-100 text-gray-700
                                                @endif">
                                                {{ $model->type }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col gap-1">
                                                <span class="inline-flex whitespace-nowrap px-2 py-1 rounded text-xs w-fit {{ $model->is_enabled ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-700' }}">
                                                    {{ $model->is_enabled ? 'Enabled' : 'Disabled' }}
                                                </span>
                                                <span class="inline-flex whitespace-nowrap px-2 py-1 rounded text-xs w-fit {{ $model->is_available_in_api ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700' }}">
                                                    {{ $model->is_available_in_api ? 'Available in API' : 'Not in API' }}
                                                </span>
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-gray-700 dark:text-gray-300">
                                            <div class="truncate text-xs" title="
Input: {{ $model->formatted_input_cost === 'n/a' ? 'n/a' : $model->formatted_input_cost . '/1M' }}
Output: {{ $model->formatted_output_cost === 'n/a' ? 'n/a' : $model->formatted_output_cost . '/1M' }}
@if($model->isChatModel()) Cached: {{ $model->formatted_cached_input_cost === 'n/a' ? 'n/a' : $model->formatted_cached_input_cost . '/1M' }} @endif
@if($model->isTranscriptionModel()) Audio: {{ $model->formatted_audio_tokens_cost === 'n/a' ? 'n/a' : $model->formatted_audio_tokens_cost . '/1M' }} @endif
">
                                                In {{ $model->formatted_input_cost === 'n/a' ? 'n/a' : $model->formatted_input_cost . '/1M' }}
                                                | Out {{ $model->formatted_output_cost === 'n/a' ? 'n/a' : $model->formatted_output_cost . '/1M' }}
                                                @if($model->isChatModel())
                                                    | Cached {{ $model->formatted_cached_input_cost === 'n/a' ? 'n/a' : $model->formatted_cached_input_cost . '/1M' }}
                                                @endif
                                                @if($model->isTranscriptionModel())
                                                    | Audio {{ $model->formatted_audio_tokens_cost === 'n/a' ? 'n/a' : $model->formatted_audio_tokens_cost . '/1M' }}
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col items-end gap-1 whitespace-nowrap">
                                                <form data-preserve-scroll action="{{ route('models.toggle', ['model' => $model]) }}" method="POST">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="q" value="{{ $search }}">
                                                    <input type="hidden" name="status" value="{{ $status }}">
                                                    <input type="hidden" name="page" value="{{ $models->currentPage() }}">
                                                    <input data-scroll-target type="hidden" name="scroll" value="">
                                                    <button type="submit" class="{{ $model->is_enabled ? 'btn-danger' : 'btn-primary' }} btn-xs font-semibold uppercase tracking-widest">
                                                        {{ $model->is_enabled ? 'Disable' : 'Approve' }}
                                                    </button>
                                                </form>

                                                <a href="{{ route('models.edit', $model) }}" class="link-action">
                                                    Edit
                                                </a>

                                                <form action="{{ route('models.destroy', $model) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this model?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="link-danger">
                                                        Delete
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                            No models found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="mt-6 min-h-[44px] [&>nav]:w-full">
                        {{ $models->onEachSide(1)->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('submit', function (event) {
            const form = event.target.closest('form[data-preserve-scroll]');
            if (!form) {
                return;
            }

            const scrollInput = form.querySelector('input[data-scroll-target]');
            if (scrollInput) {
                scrollInput.value = String(window.scrollY || 0);
            }
        });

        document.addEventListener('DOMContentLoaded', function () {
            const url = new URL(window.location.href);
            const scroll = url.searchParams.get('scroll');

            if (scroll === null) {
                return;
            }

            const scrollValue = Number.parseInt(scroll, 10);
            if (!Number.isNaN(scrollValue) && scrollValue >= 0) {
                window.scrollTo({ top: scrollValue, behavior: 'auto' });
            }

            url.searchParams.delete('scroll');
            window.history.replaceState({}, '', url.toString());
        });
    </script>
</x-app-layout>
