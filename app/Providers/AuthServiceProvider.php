<?php

namespace App\Providers;

use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    protected $policies = [];

    public function boot(): void
    {
        $this->registerGates();
    }

    protected function registerGates(): void
    {
        Gate::before(function ($user, $ability) {
            if ($user && $user->is_admin) {
                return true;
            }
        });

        Gate::define('manage_projects', fn ($user) => $user->hasPermission('manage_projects'));
        Gate::define('manage_screenings', fn ($user) => $user->hasPermission('manage_screenings'));
        Gate::define('manage_courses', fn ($user) => $user->hasPermission('manage_courses'));
        Gate::define('manage_groups', fn ($user) => $user->hasPermission('manage_groups'));
        Gate::define('manage_content', fn ($user) => $user->hasPermission('manage_content'));
        Gate::define('manage_users', fn ($user) => $user->hasPermission('manage_users'));
        Gate::define('manage_finance', fn ($user) => $user->hasPermission('manage_finance'));
        Gate::define('manage_settings', fn ($user) => $user->hasPermission('manage_settings'));
    }
}
