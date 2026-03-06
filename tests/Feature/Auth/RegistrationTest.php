<?php

namespace Tests\Feature\Auth;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        AppSetting::query()->updateOrCreate(
            ['key' => 'registration_enabled'],
            ['value' => '1']
        );
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    public function test_registration_is_enabled_by_default_when_setting_is_missing(): void
    {
        AppSetting::query()->where('key', 'registration_enabled')->delete();

        $this->get('/register')->assertOk();

        $this->get('/login')
            ->assertOk()
            ->assertSee(route('register'), false);
    }

    public function test_login_page_shows_register_link_when_registration_is_enabled(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee(route('register'), false);
    }

    public function test_first_registered_user_becomes_admin_and_is_approved(): void
    {
        $response = $this->post('/register', [
            'name' => 'First Admin',
            'email' => 'first-admin@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'first-admin@example.com',
            'is_admin' => true,
            'is_approved' => true,
        ]);
    }

    public function test_next_users_require_admin_approval_and_are_not_admins(): void
    {
        User::factory()->create([
            'is_admin' => true,
            'is_approved' => true,
        ]);

        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login'));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('users', [
            'email' => 'test@example.com',
            'is_admin' => false,
            'is_approved' => false,
        ]);
    }

    public function test_unapproved_user_cannot_log_in(): void
    {
        User::factory()->create([
            'email' => 'pending@example.com',
            'password' => bcrypt('password'),
            'is_approved' => false,
        ]);

        $response = $this->post('/login', [
            'email' => 'pending@example.com',
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_registration_routes_are_hidden_when_setting_is_disabled(): void
    {
        AppSetting::query()->updateOrCreate(
            ['key' => 'registration_enabled'],
            ['value' => '0']
        );

        $this->get('/login')
            ->assertOk()
            ->assertDontSee(route('register'), false);

        $this->get('/register')->assertNotFound();

        $this->post('/register', [
            'name' => 'Blocked User',
            'email' => 'blocked@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertDatabaseMissing('users', [
            'email' => 'blocked@example.com',
        ]);
    }

    public function test_auth_pages_show_application_version(): void
    {
        $version = (string) config('gerwazy.app_version');

        $this->get('/login')
            ->assertOk()
            ->assertSee("Version {$version}");

        $this->get('/register')
            ->assertOk()
            ->assertSee("Version {$version}");
    }
}
