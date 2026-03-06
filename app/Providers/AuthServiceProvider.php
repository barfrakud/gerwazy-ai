<?php

namespace App\Providers;

use App\Models\ChatBox;
use App\Models\User;
use App\Policies\ChatBoxPolicy;
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        ChatBox::class => ChatBoxPolicy::class,
    ];

    /**
     * Register any authentication / authorization services.
     */
    public function boot(): void
    {
        Gate::define('manage-app-settings', function (User $user): bool {
            return $user->isAdmin();
        });
    }
}
