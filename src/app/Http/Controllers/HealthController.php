<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

class HealthController
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('SELECT 1');
            $databaseUp = true;
        } catch (Throwable) {
            $databaseUp = false;
        }

        try {
            $pong = Redis::connection()->ping();
            $redisUp = $pong !== false;
        } catch (Throwable) {
            $redisUp = false;
        }

        $status = match (true) {
            !$databaseUp => 'down',
            !$redisUp => 'degraded',
            default => 'ok',
        };

        return response()->json([
            'status' => $status,
            'checks' => [
                'database' => $databaseUp ? 'up' : 'down',
                'redis' => $redisUp ? 'up' : 'down',
            ],
        ], $databaseUp ? 200 : 503);
    }
}
