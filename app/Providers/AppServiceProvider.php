<?php

namespace App\Providers;

use App\Mail\GoogleAppsScriptTransport;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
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

        Mail::extend('google_apps_script', function (array $config = []) {
            return new GoogleAppsScriptTransport(
                (string) ($config['endpoint'] ?? ''),
                (string) ($config['secret'] ?? ''),
                (string) ($config['from_name'] ?? 'KoraCart'),
            );
        });
    }
}
