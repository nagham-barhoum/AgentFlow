<?php

namespace App\Providers;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('create-staff', fn (User $user): bool => $user->role === UserRole::Admin);
        Gate::define('access-customers', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Staff], true));
        Gate::define('access-orders', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Staff], true));
        Gate::define('access-support-tickets', fn (User $user): bool => in_array($user->role, [UserRole::Admin, UserRole::Staff], true));
    }
}
