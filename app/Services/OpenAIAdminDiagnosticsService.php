<?php

namespace App\Services;

use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class OpenAIAdminDiagnosticsService
{
    public function fetchUsageAndCosts(int $days): array
    {
        $days = max(1, min(30, $days));

        $end = now()->startOfMinute();
        $start = $end->copy()->subDays($days);

        return [
            'window' => [
                'days' => $days,
                'start' => $start,
                'end' => $end,
            ],
            'costs' => $this->fetchOrganizationCosts($start, $end),
            'usage' => $this->fetchOrganizationCompletionsUsage($start, $end),
        ];
    }

    public function readApplicationLogs(int $page, int $perPage, string $level, string $query): array
    {
        $page = max(1, $page);
        $perPage = max(10, min(100, $perPage));
        $level = Str::lower(trim($level));
        $query = Str::lower(trim($query));

        $entries = $this->loadRecentLogEntries(1200);

        $filtered = array_values(array_filter($entries, static function (array $entry) use ($level, $query): bool {
            if ($level !== '' && $level !== 'all' && $entry['level'] !== $level) {
                return false;
            }

            if ($query === '') {
                return true;
            }

            return str_contains(Str::lower($entry['summary']), $query)
                || str_contains(Str::lower($entry['content']), $query);
        }));

        $total = count($filtered);
        $totalPages = max(1, (int) ceil($total / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;
        $items = array_slice($filtered, $offset, $perPage);

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'total_pages' => $totalPages,
            'from' => $total > 0 ? $offset + 1 : 0,
            'to' => $offset + count($items),
            'log_path' => storage_path('logs/laravel.log'),
        ];
    }

    private function fetchOrganizationCosts(CarbonInterface $start, CarbonInterface $end): array
    {
        $response = $this->organizationRequest('organization/costs', [
            'start_time' => $start->timestamp,
            'end_time' => $end->timestamp,
            'limit' => 100,
            'group_by' => ['line_item', 'project_id'],
        ]);

        if (! $response['ok']) {
            return [
                'ok' => false,
                'error' => $response['error'],
                'auth_mode' => $response['auth_mode'],
                'total_usd' => 0.0,
                'currency' => 'usd',
                'by_line_item' => [],
                'by_project' => [],
            ];
        }

        $rows = $response['body']['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        $total = 0.0;
        $currency = 'usd';
        $byLineItem = [];
        $byProject = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $results = $row['results'] ?? [];
            if (! is_array($results) || $results === []) {
                $results = [$row];
            }

            foreach ($results as $result) {
                if (! is_array($result)) {
                    continue;
                }

                $amount = (float) data_get($result, 'amount.value', 0);
                $currency = Str::lower((string) data_get($result, 'amount.currency', $currency));

                $lineItem = (string) ($result['line_item'] ?? 'unclassified');
                $projectId = (string) ($result['project_id'] ?? 'unknown');

                if ($amount <= 0) {
                    continue;
                }

                $total += $amount;
                $byLineItem[$lineItem] = ($byLineItem[$lineItem] ?? 0.0) + $amount;
                $byProject[$projectId] = ($byProject[$projectId] ?? 0.0) + $amount;
            }
        }

        arsort($byLineItem);
        arsort($byProject);

        return [
            'ok' => true,
            'error' => null,
            'auth_mode' => $response['auth_mode'],
            'total_usd' => round($total, 6),
            'currency' => $currency,
            'by_line_item' => $byLineItem,
            'by_project' => $byProject,
        ];
    }

    private function fetchOrganizationCompletionsUsage(CarbonInterface $start, CarbonInterface $end): array
    {
        $dailyBuckets = max(1, (int) $end->diffInDays($start) + 1);

        $response = $this->organizationRequest('organization/usage/completions', [
            'start_time' => $start->timestamp,
            'end_time' => $end->timestamp,
            'bucket_width' => '1d',
            'limit' => min($dailyBuckets, 31),
            'group_by' => ['model'],
        ]);

        if (! $response['ok']) {
            return [
                'ok' => false,
                'error' => $response['error'],
                'auth_mode' => $response['auth_mode'],
                'requests' => 0,
                'input_tokens' => 0,
                'output_tokens' => 0,
                'total_tokens' => 0,
                'by_model' => [],
            ];
        }

        $rows = $response['body']['data'] ?? [];
        if (! is_array($rows)) {
            $rows = [];
        }

        $requests = 0;
        $inputTokens = 0;
        $outputTokens = 0;
        $totalTokens = 0;
        $byModel = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $results = $row['results'] ?? [];
            if (! is_array($results)) {
                $results = [];
            }

            if ($results === [] && isset($row['model'])) {
                $results = [$row];
            }

            foreach ($results as $result) {
                if (! is_array($result)) {
                    continue;
                }

                $model = (string) ($result['model'] ?? $result['snapshot_id'] ?? 'unknown');
                $modelRequests = (int) ($result['num_model_requests'] ?? $result['requests'] ?? 0);
                $modelInputTokens = (int) ($result['input_tokens'] ?? 0);
                $modelOutputTokens = (int) ($result['output_tokens'] ?? 0);
                $modelTotalTokens = (int) ($result['total_tokens'] ?? ($modelInputTokens + $modelOutputTokens));

                $requests += $modelRequests;
                $inputTokens += $modelInputTokens;
                $outputTokens += $modelOutputTokens;
                $totalTokens += $modelTotalTokens;

                if (! isset($byModel[$model])) {
                    $byModel[$model] = [
                        'requests' => 0,
                        'input_tokens' => 0,
                        'output_tokens' => 0,
                        'total_tokens' => 0,
                    ];
                }

                $byModel[$model]['requests'] += $modelRequests;
                $byModel[$model]['input_tokens'] += $modelInputTokens;
                $byModel[$model]['output_tokens'] += $modelOutputTokens;
                $byModel[$model]['total_tokens'] += $modelTotalTokens;
            }
        }

        uasort($byModel, static fn (array $a, array $b): int => $b['requests'] <=> $a['requests']);

        return [
            'ok' => true,
            'error' => null,
            'auth_mode' => $response['auth_mode'],
            'requests' => $requests,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'total_tokens' => $totalTokens,
            'by_model' => $byModel,
        ];
    }

    private function organizationRequest(string $path, array $query): array
    {
        $apiKey = trim((string) config('openai.admin_key', ''));
        $authMode = 'admin';

        if ($apiKey === '') {
            $apiKey = trim((string) config('openai.api_key', ''));
            $authMode = 'standard';
        }

        if ($apiKey === '') {
            return [
                'ok' => false,
                'error' => 'OPENAI_API_KEY/OPENAI_ADMIN_KEY is not configured.',
                'body' => null,
                'status' => 0,
                'auth_mode' => $authMode,
            ];
        }

        $baseUrl = rtrim((string) config('openai.base_url', 'https://api.openai.com/v1'), '/');
        $url = $baseUrl.'/'.ltrim($path, '/');

        try {
            $request = Http::timeout(12)
                ->retry(1, 250)
                ->acceptJson()
                ->withToken($apiKey);

            $organization = trim((string) config('openai.organization', ''));
            if ($organization !== '') {
                $request = $request->withHeaders([
                    'OpenAI-Organization' => $organization,
                ]);
            }

            $response = $request->get($url, $query);

            $payload = $response->json();

            if (! $response->successful()) {
                $error = (string) data_get($payload, 'error.message', 'OpenAI API returned an error.');

                return [
                    'ok' => false,
                    'error' => $error,
                    'body' => is_array($payload) ? $payload : null,
                    'status' => $response->status(),
                    'auth_mode' => $authMode,
                ];
            }

            if (! is_array($payload)) {
                return [
                    'ok' => false,
                    'error' => 'OpenAI API returned an invalid response format.',
                    'body' => null,
                    'status' => $response->status(),
                    'auth_mode' => $authMode,
                ];
            }

            return [
                'ok' => true,
                'error' => null,
                'body' => $payload,
                'status' => $response->status(),
                'auth_mode' => $authMode,
            ];
        } catch (\Throwable $exception) {
            return [
                'ok' => false,
                'error' => 'Failed to fetch data from OpenAI API: '.$exception->getMessage(),
                'body' => null,
                'status' => 0,
                'auth_mode' => $authMode,
            ];
        }
    }

    private function loadRecentLogEntries(int $maxEntries): array
    {
        $logPath = storage_path('logs/laravel.log');
        if (! is_file($logPath)) {
            return [];
        }

        $tailContent = $this->readTailContents($logPath, 3 * 1024 * 1024);
        if (trim($tailContent) === '') {
            return [];
        }

        $chunks = preg_split(
            '/(?=^\[\d{4}-\d{2}-\d{2} [^\]]+\]\s+\w+\.[A-Z]+:\s)/m',
            $tailContent,
            -1,
            PREG_SPLIT_NO_EMPTY
        );

        if (! is_array($chunks)) {
            return [];
        }

        $entries = [];

        foreach ($chunks as $chunk) {
            $entry = trim((string) $chunk);
            if ($entry === '') {
                continue;
            }

            if (! preg_match('/^\[(?<timestamp>[^\]]+)\]\s+\w+\.(?<level>[A-Z]+):\s(?<message>.+)$/s', $entry, $matches)) {
                continue;
            }

            $summary = trim(preg_replace('/\s+/', ' ', (string) ($matches['message'] ?? '')) ?? '');

            $entries[] = [
                'timestamp' => (string) ($matches['timestamp'] ?? ''),
                'level' => Str::lower((string) ($matches['level'] ?? 'unknown')),
                'summary' => Str::limit($summary, 220),
                'content' => $entry,
            ];
        }

        $entries = array_reverse($entries);

        if (count($entries) > $maxEntries) {
            $entries = array_slice($entries, 0, $maxEntries);
        }

        return $entries;
    }

    private function readTailContents(string $path, int $maxBytes): string
    {
        $size = filesize($path);
        if ($size === false || $size <= 0) {
            return '';
        }

        $bytesToRead = min($maxBytes, $size);
        $offset = $size - $bytesToRead;
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return '';
        }

        if ($offset > 0) {
            fseek($handle, $offset);
        }

        $contents = (string) fread($handle, $bytesToRead);
        fclose($handle);

        if ($offset > 0) {
            $firstNewLinePos = strpos($contents, "\n");
            if ($firstNewLinePos !== false) {
                $contents = (string) substr($contents, $firstNewLinePos + 1);
            }
        }

        return $contents;
    }
}
