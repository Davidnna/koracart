<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Bind application services here when required.
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();
    }
}
