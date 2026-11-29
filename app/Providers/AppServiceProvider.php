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
        // No database access during boot: preview mode is explicitly configured.
    }
}
