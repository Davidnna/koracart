<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class ProductionHealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        return response()->json([
            'status' => 'ok',
            'commit' => (string) config('app.release_commit', 'unknown'),
        ])->header('Cache-Control', 'no-store, private');
    }
}
