<?php

namespace Tests\Feature\Admin;

use App\Models\AIModel;
use App\Models\User;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class ModelManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_non_admin_cannot_access_models_management(): void
    {
        $user = User::factory()->create([
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $this->actingAs($user)
            ->get(route('models.index'))
            ->assertForbidden();
    }

    public function test_admin_can_trigger_models_sync(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('syncModelsFromOpenAI')
            ->once()
            ->andReturn([
                'success' => true,
                'created' => 4,
                'updated' => 2,
                'unchanged' => 1,
                'disabled' => 1,
            ]);

        $this->app->instance(openAIService::class, $service);

        $this->actingAs($admin)
            ->post(route('models.sync'))
            ->assertRedirect(route('models.index'))
            ->assertSessionHas('success');
    }

    public function test_admin_can_toggle_model_approval(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $model = AIModel::query()->create([
            'name' => 'GPT Test',
            'code' => 'gpt-test',
            'type' => 'Chat',
            'is_enabled' => false,
            'input_cost' => 1.00,
            'output_cost' => 2.00,
            'purpose' => 'Test model',
        ]);

        $this->actingAs($admin)
            ->patch(route('models.toggle', $model))
            ->assertRedirect(route('models.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('models', [
            'id' => $model->id,
            'is_enabled' => true,
        ]);
    }

    public function test_admin_can_search_and_filter_models_by_status(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        AIModel::query()->create([
            'name' => 'GPT Enabled',
            'code' => 'gpt-enabled',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 1.00,
            'output_cost' => 2.00,
            'purpose' => 'Enabled model',
        ]);

        AIModel::query()->create([
            'name' => 'GPT Disabled',
            'code' => 'gpt-disabled',
            'type' => 'Chat',
            'is_enabled' => false,
            'input_cost' => 1.00,
            'output_cost' => 2.00,
            'purpose' => 'Disabled model',
        ]);

        $this->actingAs($admin)
            ->get(route('models.index', ['q' => 'GPT', 'status' => 'disabled']))
            ->assertOk()
            ->assertSee('GPT Disabled')
            ->assertDontSee('GPT Enabled');
    }

    public function test_toggle_preserves_current_filters_in_redirect(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $model = AIModel::query()->create([
            'name' => 'GPT Filtered',
            'code' => 'gpt-filtered',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 1.00,
            'output_cost' => 2.00,
        ]);

        $this->actingAs($admin)
            ->patch(route('models.toggle', [
                'model' => $model,
                'q' => 'GPT',
                'status' => 'enabled',
            ]))
            ->assertRedirect(route('models.index', [
                'q' => 'GPT',
                'status' => 'enabled',
            ]));
    }

    public function test_toggle_preserves_scroll_position_in_redirect(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $model = AIModel::query()->create([
            'name' => 'GPT Scroll',
            'code' => 'gpt-scroll',
            'type' => 'Chat',
            'is_enabled' => true,
            'input_cost' => 1.00,
            'output_cost' => 2.00,
        ]);

        $this->actingAs($admin)
            ->patch(route('models.toggle', $model), [
                'q' => 'GPT',
                'status' => 'enabled',
                'page' => 2,
                'scroll' => 740,
            ])
            ->assertRedirect(route('models.index', [
                'q' => 'GPT',
                'status' => 'enabled',
                'page' => 2,
                'scroll' => 740,
            ]));
    }

    public function test_admin_can_create_video_model_type(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $this->actingAs($admin)
            ->post(route('models.store'), [
                'name' => 'Sora Preview',
                'code' => 'sora-preview',
                'type' => 'Video',
                'is_enabled' => '0',
                'input_cost' => '0',
                'output_cost' => '0',
                'purpose' => 'Video generation model',
            ])
            ->assertRedirect(route('models.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('models', [
            'code' => 'sora-preview',
            'type' => 'Video',
        ]);
    }
}
