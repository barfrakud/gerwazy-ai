<?php

namespace Database\Seeders;

use App\Models\User;
use RuntimeException;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! $this->canRunDevSeeders()) {
            throw new RuntimeException(
                'UserSeeder is development-only. Use APP_ENV=local/testing or set ALLOW_DEV_SEEDERS=true explicitly.'
            );
        }

        User::updateOrCreate(
            ['email' => 'admin@example.test'],
            [
                'name' => 'Local Admin',
                'password' => Hash::make((string) env('DEV_ADMIN_PASSWORD', 'local-dev-admin-password')),
                'email_verified_at' => now(),
                'is_admin' => true,
                'is_approved' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@example.test'],
            [
                'name' => 'Test User',
                'password' => Hash::make((string) env('DEV_USER_PASSWORD', 'local-dev-user-password')),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_approved' => true,
            ]
        );

        User::updateOrCreate(
            ['email' => 'dev@example.test'],
            [
                'name' => 'Developer',
                'password' => Hash::make((string) env('DEV_DEVELOPER_PASSWORD', 'local-dev-developer-password')),
                'email_verified_at' => now(),
                'is_admin' => false,
                'is_approved' => true,
            ]
        );
    }

    private function canRunDevSeeders(): bool
    {
        return app()->environment(['local', 'testing'])
            || (bool) config('gerwazy.allow_dev_seeders', false);
    }
}
