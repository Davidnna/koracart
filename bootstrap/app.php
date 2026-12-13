<?php

use App\Http\Middleware\RoleMiddleware;
use App\Http\Middleware\ExpireReservationsOnTraffic;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->append(ExpireReservationsOnTraffic::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->validateCsrfTokens(except: ['payments/paystack/webhook']);
        $middleware->alias([
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Application-specific exception reporting can be configured here.
    })
    ->create();
