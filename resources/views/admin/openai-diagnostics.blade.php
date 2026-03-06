<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between gap-3 flex-wrap">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                OpenAI Diagnostics
            </h2>
            <div class="flex items-center gap-2">
                <a href="{{ route('admin.settings.edit') }}" class="btn-muted btn-sm">
                    Admin Settings
                </a>
                <a href="{{ route('models.index') }}" class="btn-primary btn-sm">
                    Models
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-6">
            @php
                $window = $dashboard['window'] ?? [];
                $costs = $dashboard['costs'] ?? [];
                $usage = $dashboard['usage'] ?? [];
            @endphp

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex items-end justify-between gap-4 flex-wrap">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">OpenAI API Usage & Costs</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            Range:
                            {{ optional($window['start'] ?? null)->format('Y-m-d H:i') }}
                            -
                            {{ optional($window['end'] ?? null)->format('Y-m-d H:i') }}
                        </p>
                    </div>

                    <form method="GET" action="{{ route('admin.openai.diagnostics') }}" class="flex items-center gap-2">
                        <label for="days" class="text-sm text-gray-700 dark:text-gray-300">Range:</label>
                        <select id="days" name="days" class="rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            <option value="1" {{ $days === 1 ? 'selected' : '' }}>Last 24h</option>
                            <option value="7" {{ $days === 7 ? 'selected' : '' }}>Last 7 days</option>
                            <option value="30" {{ $days === 30 ? 'selected' : '' }}>Last 30 days</option>
                        </select>
                        @if ($logLevel !== 'all')
                            <input type="hidden" name="log_level" value="{{ $logLevel }}">
                        @endif
                        @if ($logQuery !== '')
                            <input type="hidden" name="log_q" value="{{ $logQuery }}">
                        @endif
                        <button type="submit" class="btn-primary btn-md">
                            Refresh
                        </button>
                    </form>
                </div>

                @if (! ($costs['ok'] ?? false))
                    <div class="mt-4 p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                        <p class="font-semibold">Failed to fetch costs from OpenAI API.</p>
                        <p class="mt-1">{{ $costs['error'] ?? 'No error details available.' }}</p>
                        <p class="mt-1">Auth mode: {{ strtoupper($costs['auth_mode'] ?? 'unknown') }}. For organization endpoints, `OPENAI_ADMIN_KEY` is usually required.</p>
                    </div>
                @endif

                @if (! ($usage['ok'] ?? false))
                    <div class="mt-4 p-4 rounded-lg bg-amber-50 border border-amber-200 text-amber-900 text-sm">
                        <p class="font-semibold">Failed to fetch usage (completions) from OpenAI API.</p>
                        <p class="mt-1">{{ $usage['error'] ?? 'No error details available.' }}</p>
                        <p class="mt-1">Auth mode: {{ strtoupper($usage['auth_mode'] ?? 'unknown') }}.</p>
                    </div>
                @endif

                <div class="mt-6 grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                        <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">Estimated Cost</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">
                            ${{ number_format((float) ($costs['total_usd'] ?? 0), 4) }}
                        </p>
                    </div>
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                        <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">Requests</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ number_format((int) ($usage['requests'] ?? 0)) }}
                        </p>
                    </div>
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                        <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">Input Tokens</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ number_format((int) ($usage['input_tokens'] ?? 0)) }}
                        </p>
                    </div>
                    <div class="rounded-lg border border-gray-200 dark:border-gray-700 p-4">
                        <p class="text-xs uppercase tracking-wider text-gray-500 dark:text-gray-400">Output Tokens</p>
                        <p class="mt-1 text-2xl font-semibold text-gray-900 dark:text-gray-100">
                            {{ number_format((int) ($usage['output_tokens'] ?? 0)) }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 grid grid-cols-1 xl:grid-cols-2 gap-6">
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Costs by line item</h4>
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-900/40">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Line item</th>
                                        <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">USD</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @forelse (($costs['by_line_item'] ?? []) as $lineItem => $amount)
                                        <tr>
                                            <td class="px-4 py-2 text-gray-800 dark:text-gray-200">{{ $lineItem }}</td>
                                            <td class="px-4 py-2 text-right text-gray-800 dark:text-gray-200">${{ number_format((float) $amount, 6) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="2" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">
                                                No data.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div>
                        <h4 class="text-sm font-semibold text-gray-900 dark:text-gray-100 mb-2">Completions by model</h4>
                        <div class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                            <table class="min-w-full text-sm">
                                <thead class="bg-gray-50 dark:bg-gray-900/40">
                                    <tr>
                                        <th class="px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Model</th>
                                        <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Req</th>
                                        <th class="px-4 py-2 text-right font-semibold text-gray-700 dark:text-gray-300">Tokens</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                    @forelse (($usage['by_model'] ?? []) as $model => $row)
                                        <tr>
                                            <td class="px-4 py-2 text-gray-800 dark:text-gray-200">{{ $model }}</td>
                                            <td class="px-4 py-2 text-right text-gray-800 dark:text-gray-200">{{ number_format((int) ($row['requests'] ?? 0)) }}</td>
                                            <td class="px-4 py-2 text-right text-gray-800 dark:text-gray-200">{{ number_format((int) ($row['total_tokens'] ?? 0)) }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="3" class="px-4 py-6 text-center text-gray-500 dark:text-gray-400">
                                                No data.
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                @php
                    $refreshLogsQuery = ['days' => $days, 'log_page' => 1];
                    if ($logLevel !== 'all') {
                        $refreshLogsQuery['log_level'] = $logLevel;
                    }
                    if ($logQuery !== '') {
                        $refreshLogsQuery['log_q'] = $logQuery;
                    }
                @endphp

                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900 dark:text-gray-100">Application Logs</h3>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            Source: {{ $logs['log_path'] ?? storage_path('logs/laravel.log') }}
                        </p>
                        <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                            Tip: search for `TRX-...` or `transcription_error_reference` to find specific transcription errors.
                        </p>
                    </div>
                    <a href="{{ route('admin.openai.diagnostics', $refreshLogsQuery) }}"
                        class="btn-primary btn-md">
                        Refresh
                    </a>
                </div>

                <form method="GET" action="{{ route('admin.openai.diagnostics') }}" class="mt-4 grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
                    <input type="hidden" name="days" value="{{ $days }}">

                    <div class="md:col-span-1">
                        <label for="log_level" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Level</label>
                        <select id="log_level" name="log_level" class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300">
                            @foreach (['all', 'debug', 'info', 'notice', 'warning', 'error', 'critical', 'alert', 'emergency'] as $option)
                                <option value="{{ $option }}" {{ $logLevel === $option ? 'selected' : '' }}>
                                    {{ strtoupper($option) }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="md:col-span-3">
                        <label for="log_q" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Search</label>
                        <input
                            id="log_q"
                            type="text"
                            name="log_q"
                            value="{{ $logQuery }}"
                            placeholder="e.g. TRX-AB12CD34, transcription_error_reference, unsupported_value..."
                            class="w-full rounded-md border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300"
                        >
                    </div>

                    <div class="md:col-span-1 flex gap-2">
                        <button type="submit" class="btn-primary btn-md">
                            Filter
                        </button>
                        <a href="{{ route('admin.openai.diagnostics', ['days' => $days]) }}" class="btn-muted btn-md">
                            Clear
                        </a>
                    </div>
                </form>

                <div class="mt-4 border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 dark:bg-gray-900/40">
                            <tr>
                                <th class="w-[19%] px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Timestamp</th>
                                <th class="w-[12%] px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Level</th>
                                <th class="w-[69%] px-4 py-2 text-left font-semibold text-gray-700 dark:text-gray-300">Message</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse (($logs['items'] ?? []) as $entry)
                                <tr>
                                    <td class="px-4 py-3 text-gray-700 dark:text-gray-300 align-top">{{ $entry['timestamp'] }}</td>
                                    <td class="px-4 py-3 align-top">
                                        <span class="inline-flex px-2 py-1 rounded text-xs font-semibold uppercase
                                            @if (($entry['level'] ?? '') === 'error' || ($entry['level'] ?? '') === 'critical' || ($entry['level'] ?? '') === 'alert' || ($entry['level'] ?? '') === 'emergency')
                                                bg-red-100 text-red-700
                                            @elseif (($entry['level'] ?? '') === 'warning')
                                                bg-amber-100 text-amber-700
                                            @elseif (($entry['level'] ?? '') === 'info' || ($entry['level'] ?? '') === 'notice')
                                                bg-blue-100 text-blue-700
                                            @else
                                                bg-gray-100 text-gray-700
                                            @endif">
                                            {{ strtoupper($entry['level'] ?? 'unknown') }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-gray-800 dark:text-gray-200">
                                        <details>
                                            <summary class="cursor-pointer">{{ $entry['summary'] }}</summary>
                                            <pre class="mt-2 p-3 rounded bg-gray-50 dark:bg-gray-900/60 text-xs whitespace-pre-wrap break-words">{{ $entry['content'] }}</pre>
                                        </details>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="3" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                        No logs for the selected filter.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @php
                    $currentLogPage = (int) ($logs['page'] ?? 1);
                    $totalLogPages = (int) ($logs['total_pages'] ?? 1);
                    $queryBase = ['days' => $days];
                    if ($logLevel !== 'all') {
                        $queryBase['log_level'] = $logLevel;
                    }
                    if ($logQuery !== '') {
                        $queryBase['log_q'] = $logQuery;
                    }
                @endphp

                <div class="mt-4 flex items-center justify-between gap-3">
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Showing {{ $logs['from'] ?? 0 }} to {{ $logs['to'] ?? 0 }} of {{ $logs['total'] ?? 0 }} results.
                    </p>

                    <div class="flex items-center gap-2">
                        @if ($currentLogPage > 1)
                            <a href="{{ route('admin.openai.diagnostics', array_merge($queryBase, ['log_page' => $currentLogPage - 1])) }}"
                                class="btn-muted btn-sm">
                                Previous
                            </a>
                        @else
                            <span class="btn-muted btn-sm opacity-50">
                                Previous
                            </span>
                        @endif

                        <span class="text-sm text-gray-700 dark:text-gray-300">
                            Page {{ $currentLogPage }} / {{ $totalLogPages }}
                        </span>

                        @if ($currentLogPage < $totalLogPages)
                            <a href="{{ route('admin.openai.diagnostics', array_merge($queryBase, ['log_page' => $currentLogPage + 1])) }}"
                                class="btn-muted btn-sm">
                                Next
                            </a>
                        @else
                            <span class="btn-muted btn-sm opacity-50">
                                Next
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
