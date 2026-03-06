<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // \App\Models\User::factory(10)->create();

        // \App\Models\User::factory()->create([
        //     'name' => 'Test User',
        //     'email' => 'test@example.com',
        // ]);

        $this->call([
            AppSettingSeeder::class,
            AIModelSeeder::class,
        ]);

        if ($this->canRunDevSeeders()) {
            $this->call([
                UserSeeder::class,
            ]);
        }
    }

    private function canRunDevSeeders(): bool
    {
        return app()->environment(['local', 'testing'])
            || (bool) config('gerwazy.allow_dev_seeders', false);
    }
}
