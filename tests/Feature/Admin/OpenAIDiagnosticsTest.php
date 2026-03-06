<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Services\OpenAIAdminDiagnosticsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class OpenAIDiagnosticsTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_non_admin_cannot_access_openai_diagnostics(): void
    {
        $user = User::factory()->create([
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $this->actingAs($user)
            ->get(route('admin.openai.diagnostics'))
            ->assertForbidden();
    }

    public function test_admin_can_view_openai_diagnostics_page(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $service = Mockery::mock(OpenAIAdminDiagnosticsService::class);
        $service->shouldReceive('fetchUsageAndCosts')
            ->once()
            ->with(7)
            ->andReturn($this->fakeDashboardPayload());
        $service->shouldReceive('readApplicationLogs')
            ->once()
            ->with(1, 50, 'all', '')
            ->andReturn($this->fakeLogsPayload());

        $this->app->instance(OpenAIAdminDiagnosticsService::class, $service);

        $this->actingAs($admin)
            ->get(route('admin.openai.diagnostics'))
            ->assertOk()
            ->assertSee('OpenAI Diagnostics')
            ->assertSee('OpenAI API Usage')
            ->assertSee('Application Logs')
            ->assertSee('gpt-5-nano')
            ->assertSee('Unsupported value:');
    }

    public function test_admin_filters_are_forwarded_to_diagnostics_service(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $service = Mockery::mock(OpenAIAdminDiagnosticsService::class);
        $service->shouldReceive('fetchUsageAndCosts')
            ->once()
            ->with(30)
            ->andReturn($this->fakeDashboardPayload());
        $service->shouldReceive('readApplicationLogs')
            ->once()
            ->with(2, 50, 'error', 'temperature')
            ->andReturn($this->fakeLogsPayload([
                'page' => 2,
            ]));

        $this->app->instance(OpenAIAdminDiagnosticsService::class, $service);

        $this->actingAs($admin)
            ->get(route('admin.openai.diagnostics', [
                'days' => 30,
                'log_level' => 'error',
                'log_q' => 'temperature',
                'log_page' => 2,
            ]))
            ->assertOk();
    }

    private function fakeDashboardPayload(): array
    {
        return [
            'window' => [
                'days' => 7,
                'start' => now()->subDays(7),
                'end' => now(),
            ],
            'costs' => [
                'ok' => true,
                'error' => null,
                'auth_mode' => 'admin',
                'total_usd' => 1.2345,
                'currency' => 'usd',
                'by_line_item' => [
                    'completions' => 1.2345,
                ],
                'by_project' => [
                    'proj_1' => 1.2345,
                ],
            ],
            'usage' => [
                'ok' => true,
                'error' => null,
                'auth_mode' => 'admin',
                'requests' => 16,
                'input_tokens' => 12345,
                'output_tokens' => 6789,
                'total_tokens' => 19134,
                'by_model' => [
                    'gpt-5-nano' => [
                        'requests' => 16,
                        'input_tokens' => 12345,
                        'output_tokens' => 6789,
                        'total_tokens' => 19134,
                    ],
                ],
            ],
        ];
    }

    private function fakeLogsPayload(array $overrides = []): array
    {
        return array_merge([
            'items' => [
                [
                    'timestamp' => '2026-02-27 15:34:55',
                    'level' => 'warning',
                    'summary' => "Unsupported value: 'temperature' does not support 0.3 with this model.",
                    'content' => '[2026-02-27 15:34:55] local.WARNING: Unsupported value: ...',
                ],
            ],
            'total' => 1,
            'page' => 1,
            'per_page' => 50,
            'total_pages' => 1,
            'from' => 1,
            'to' => 1,
            'log_path' => storage_path('logs/laravel.log'),
        ], $overrides);
    }
}
