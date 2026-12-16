<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Application bindings are registered here as domain services are restored.
    }

    public function boot(): void
    {
        // Runtime policies and observers are registered here after the database foundation is available.
    }
}
