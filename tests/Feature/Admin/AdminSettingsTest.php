<?php

namespace Tests\Feature\Admin;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_admin_settings(): void
    {
        $user = User::factory()->create([
            'is_admin' => false,
            'is_approved' => true,
        ]);

        $this->actingAs($user)
            ->get(route('admin.settings.edit'))
            ->assertForbidden();
    }

    public function test_admin_can_toggle_registration_and_approve_pending_user(): void
    {
        $admin = User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $pendingUser = User::factory()->create([
            'is_admin' => false,
            'is_approved' => false,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.settings.edit'))
            ->assertOk()
            ->assertSee('Pending Accounts for Approval');

        $this->actingAs($admin)
            ->put(route('admin.settings.update'), [
                'registration_enabled' => '1',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('app_settings', [
            'key' => 'registration_enabled',
            'value' => '1',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.settings.users.approve', $pendingUser))
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'id' => $pendingUser->id,
            'is_approved' => true,
        ]);
    }

    public function test_enabled_registration_allows_guest_register_page(): void
    {
        AppSetting::query()->updateOrCreate(
            ['key' => 'registration_enabled'],
            ['value' => '1']
        );

        $this->get('/register')->assertOk();
    }
}
