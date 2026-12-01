<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Your account is inactive.');
        abort_unless($user->hasRole(...$roles), 403, 'You are not authorised to access this area.');

        return $next($request);
    }
}
