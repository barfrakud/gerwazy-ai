<?php

namespace Tests\Feature\Admin;

use App\Models\PromptTemplate;
use App\Models\User;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery;
use Tests\TestCase;

class PromptTemplateManagementTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_non_admin_cannot_access_prompt_management(): void
    {
        $user = User::factory()->create([
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $this->actingAs($user)
            ->get(route('admin.prompts.index'))
            ->assertForbidden();
    }

    public function test_admin_can_import_prompts_from_external_source(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('fetchExternalPromptLibrary')
            ->once()
            ->andReturn([
                'Role One' => 'Prompt One',
                'Role Two' => 'Prompt Two',
            ]);

        $this->app->instance(openAIService::class, $service);

        $this->actingAs($admin)
            ->post(route('admin.prompts.import'))
            ->assertRedirect(route('admin.prompts.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('prompt_templates', [
            'name' => 'Role One',
            'is_enabled' => true,
        ]);
        $this->assertDatabaseHas('prompt_templates', [
            'name' => 'Role Two',
            'is_enabled' => true,
        ]);
    }

    public function test_admin_can_update_and_toggle_prompt(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $prompt = PromptTemplate::create([
            'name' => 'Original Name',
            'content' => 'Original Content',
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->put(route('admin.prompts.update', $prompt), [
                'name' => 'Updated Name',
                'content' => 'Updated content body',
                'is_enabled' => '1',
            ])
            ->assertRedirect(route('admin.prompts.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('prompt_templates', [
            'id' => $prompt->id,
            'name' => 'Updated Name',
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.prompts.toggle', $prompt))
            ->assertRedirect(route('admin.prompts.index'));

        $this->assertDatabaseHas('prompt_templates', [
            'id' => $prompt->id,
            'is_enabled' => false,
        ]);
    }

    public function test_admin_can_search_prompt_templates(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        PromptTemplate::create([
            'name' => 'Laravel Helper',
            'content' => 'Prompt about laravel',
            'is_enabled' => true,
        ]);

        PromptTemplate::create([
            'name' => 'Marketing Copywriter',
            'content' => 'Prompt about copywriting',
            'is_enabled' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.prompts.index', ['q' => 'Laravel']))
            ->assertOk()
            ->assertSee('Laravel Helper')
            ->assertDontSee('Marketing Copywriter');
    }

    public function test_import_skips_malformed_prompt_rows_without_failing(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('fetchExternalPromptLibrary')
            ->once()
            ->andReturn([
                str_repeat('X', 260) => 'top',
                'Valid Role' => 'This is a valid prompt body.',
            ]);

        $this->app->instance(openAIService::class, $service);

        $this->actingAs($admin)
            ->post(route('admin.prompts.import'))
            ->assertRedirect(route('admin.prompts.index'))
            ->assertSessionHas('status', function (string $status): bool {
                return str_contains($status, 'Dodano: 1')
                    && str_contains($status, 'pominieto: 1');
            });

        $this->assertDatabaseHas('prompt_templates', [
            'name' => 'Valid Role',
            'is_enabled' => true,
        ]);
        $this->assertDatabaseCount('prompt_templates', 1);
    }

    public function test_import_extracts_frontmatter_metadata_and_stores_clean_prompt_body(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('fetchExternalPromptLibrary')
            ->once()
            ->andReturn([
                'DevOps Automator' => <<<'PROMPT'
---
name: devops-automator
description: "Automation agent for CI/CD and infra."
model: sonnet
color: orange
tools: Write, Read, Edit, Bash
permissionMode: acceptEdits
---
You are a DevOps automation expert.
PROMPT,
            ]);

        $this->app->instance(openAIService::class, $service);

        $this->actingAs($admin)
            ->post(route('admin.prompts.import'))
            ->assertRedirect(route('admin.prompts.index'))
            ->assertSessionHas('status');

        $prompt = PromptTemplate::query()->where('name', 'DevOps Automator')->first();

        $this->assertNotNull($prompt);
        $this->assertSame('devops-automator', $prompt->slug);
        $this->assertSame('Automation agent for CI/CD and infra.', $prompt->description);
        $this->assertSame('sonnet', $prompt->model);
        $this->assertSame('orange', $prompt->color);
        $this->assertSame('acceptEdits', $prompt->permission_mode);
        $this->assertSame('You are a DevOps automation expert.', $prompt->content);
        $this->assertSame(
            ['Write', 'Read', 'Edit', 'Bash'],
            $prompt->tools
        );
        $this->assertStringContainsString('name: devops-automator', (string) $prompt->raw_content);
    }

    public function test_import_refreshes_existing_prompt_with_parsed_metadata(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        PromptTemplate::create([
            'name' => 'DevOps Automator',
            'content' => 'Legacy raw content',
            'is_enabled' => false,
        ]);

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('fetchExternalPromptLibrary')
            ->once()
            ->andReturn([
                'DevOps Automator' => <<<'PROMPT'
---
name: devops-automator
description: "Automation agent for CI/CD and infra."
model: sonnet
color: orange
tools: Write, Read, Edit, Bash
permissionMode: acceptEdits
---
You are a DevOps automation expert.
PROMPT,
            ]);

        $this->app->instance(openAIService::class, $service);

        $this->actingAs($admin)
            ->post(route('admin.prompts.import'))
            ->assertRedirect(route('admin.prompts.index'))
            ->assertSessionHas('status');

        $prompt = PromptTemplate::query()->where('name', 'DevOps Automator')->first();

        $this->assertNotNull($prompt);
        $this->assertFalse($prompt->is_enabled);
        $this->assertSame('devops-automator', $prompt->slug);
        $this->assertSame('sonnet', $prompt->model);
        $this->assertSame('You are a DevOps automation expert.', $prompt->content);
    }
}
