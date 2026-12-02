<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

class HealthController extends Controller
{
    /**
     * Health check.
     *
     * Lets the client and uptime checks see that the API is up and can reach the
     * database. Needs no sign-in.
     *
     * @unauthenticated
     */
    public function __invoke(): JsonResponse
    {
        try {
            // Cheapest possible round trip: proves the connection works without touching tables.
            DB::select('select 1');
        } catch (Throwable) {
            return response()->json(['status' => 'degraded', 'database' => 'error'], 503);
        }

        return response()->json(['status' => 'ok', 'database' => 'ok']);
    }
}
