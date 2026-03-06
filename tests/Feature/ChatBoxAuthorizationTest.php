<?php

namespace Tests\Feature;

use App\Models\ChatBox;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatBoxAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_cannot_view_chatbox_that_belongs_to_other_user(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $chatBox = ChatBox::create([
            'user_id' => $owner->id,
            'messages' => json_encode([
                ['role' => 'system', 'content' => 'You are a helper'],
                ['role' => 'user', 'content' => 'Hello'],
            ]),
            'total_tokens' => '42',
        ]);

        $this->actingAs($intruder)
            ->get(route('chatbox', $chatBox))
            ->assertForbidden();
    }

    public function test_user_cannot_delete_chatbox_that_belongs_to_other_user(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();

        $chatBox = ChatBox::create([
            'user_id' => $owner->id,
            'messages' => json_encode([
                ['role' => 'system', 'content' => 'You are a helper'],
                ['role' => 'user', 'content' => 'Delete me?'],
            ]),
            'total_tokens' => '33',
        ]);

        $this->actingAs($intruder)
            ->delete(route('chatbox.destroy', $chatBox))
            ->assertForbidden();

        $this->assertDatabaseHas('chatboxes', ['id' => $chatBox->id]);
    }

    public function test_user_can_open_own_chatbox_and_start_new_chat(): void
    {
        $user = User::factory()->create();

        $chatBox = ChatBox::create([
            'user_id' => $user->id,
            'messages' => json_encode([
                ['role' => 'system', 'content' => 'You are a helper'],
                ['role' => 'user', 'content' => 'My chat'],
            ]),
            'total_tokens' => '77',
        ]);

        $this->actingAs($user)
            ->get(route('chatbox', $chatBox))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('chatbox'))
            ->assertOk();
    }
}
