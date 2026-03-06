<?php

namespace Tests\Unit;

use App\Services\OpenAIAdminDiagnosticsService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OpenAIAdminDiagnosticsServiceTest extends TestCase
{
    public function test_completions_usage_request_never_exceeds_daily_limit(): void
    {
        config()->set('openai.api_key', 'test-key');
        config()->set('openai.admin_key', '');
        config()->set('openai.organization', '');
        config()->set('openai.base_url', 'https://api.openai.com/v1');

        Http::fake(static function (Request $request) {
            if (str_contains($request->url(), 'organization/costs')) {
                return Http::response([
                    'data' => [],
                ], 200);
            }

            if (str_contains($request->url(), 'organization/usage/completions')) {
                parse_str((string) parse_url($request->url(), PHP_URL_QUERY), $query);

                TestCase::assertLessThanOrEqual(31, (int) ($query['limit'] ?? 0));

                return Http::response([
                    'data' => [],
                ], 200);
            }

            return Http::response([], 404);
        });

        $service = new OpenAIAdminDiagnosticsService;
        $result = $service->fetchUsageAndCosts(30);

        $this->assertTrue($result['usage']['ok']);
        $this->assertTrue($result['costs']['ok']);
        Http::assertSentCount(2);
    }
}
