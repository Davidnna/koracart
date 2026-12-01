<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ExpireReservationsOnTraffic
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!$request->is('up') && Cache::add('koracart:reservation-expiry:last-run', true, now()->addMinutes(5))) {
            try {
                $exitCode = Artisan::call('koracart:expire-reservations');
                if ($exitCode !== 0) {
                    Cache::forget('koracart:reservation-expiry:last-run');
                }
            } catch (Throwable $exception) {
                Cache::forget('koracart:reservation-expiry:last-run');
                report($exception);
            }
        }

        return $next($request);
    }
}
