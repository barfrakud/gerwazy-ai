<?php

namespace Tests\Feature\Livewire;

use App\Livewire\ChatBox;
use App\Models\ChatBox as ChatBoxModel;
use App\Models\User;
use App\Services\openAIService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class ChatBoxPromptSelectionTest extends TestCase
{
    use RefreshDatabase;

    protected function tearDown(): void
    {
        Mockery::close();

        parent::tearDown();
    }

    public function test_selecting_prompt_role_sets_message_content(): void
    {
        $user = User::factory()->create();

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('availableGPTRoles')
            ->atLeast()
            ->once()
            ->andReturn([
                'Role A' => 'Prompt A content',
            ]);
        $service->shouldReceive('availableGPTModels')
            ->atLeast()
            ->once()
            ->andReturn([
                'gpt-4o-mini' => 'GPT-4o mini',
            ]);

        $this->app->instance(openAIService::class, $service);

        Livewire::actingAs($user)
            ->test(ChatBox::class, ['chatbox' => new ChatBoxModel])
            ->set('chatBoxRole', 'Role A')
            ->assertSet('message', 'Prompt A content');
    }

    public function test_prompt_search_filters_by_name_and_content(): void
    {
        $user = User::factory()->create();

        $service = Mockery::mock(openAIService::class);
        $service->shouldReceive('availableGPTRoles')
            ->atLeast()
            ->once()
            ->andReturn([
                'Laravel Architect' => 'Build robust app architecture and API contracts.',
                'Marketing Writer' => 'Create conversion copy for social media posts.',
            ]);
        $service->shouldReceive('availableGPTModels')
            ->atLeast()
            ->once()
            ->andReturn([
                'gpt-4o-mini' => 'GPT-4o mini',
            ]);

        $this->app->instance(openAIService::class, $service);

        Livewire::actingAs($user)
            ->test(ChatBox::class, ['chatbox' => new ChatBoxModel])
            ->set('promptSearch', 'writer')
            ->assertSee('Marketing Writer')
            ->assertDontSee('Laravel Architect')
            ->set('promptSearch', 'api contracts')
            ->assertSee('Laravel Architect')
            ->assertDontSee('Marketing Writer');
    }
}
