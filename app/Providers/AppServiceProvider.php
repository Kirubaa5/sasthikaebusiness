<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Services are resolved through Laravel's container.
    }

    public function boot(): void
    {
        \Illuminate\Support\Facades\Gate::define('manage-content', fn (\App\Models\User $user) => in_array($user->role, ['admin', 'editor'], true));
        \Illuminate\Support\Facades\Gate::define('manage-business', fn (\App\Models\User $user) => $user->role === 'admin');
        $this->app->scoped(\App\Services\BusinessSettings::class);
        \Illuminate\Support\Facades\View::composer(['components.layout', 'pages.contact', 'pages.about', 'pages.policy'], function ($view) {
            $view->with('business', app(\App\Services\BusinessSettings::class)->all());
        });
    }
}
