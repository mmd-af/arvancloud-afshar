<?php

namespace App\Http\Middleware;

use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class FailOpenRateLimit
{
    public function handle(Request $request, Closure $next): Response
    {
        $isInternal = (bool)$request->attributes->get('caller_is_internal', false);
        $customerId = $request->attributes->get('caller_customer_id');

        if ($isInternal) {
            $key = 'rate_limit:internal:' . ($request->ip() ?? 'unknown');
            $maxAttempts = (int)config('capacity.rate_limit_per_minute.internal', 600);
        } else {
            $key = 'rate_limit:customer:' . ($customerId ?? ($request->ip() ?? 'unknown'));
            $maxAttempts = (int)config('capacity.rate_limit_per_minute.customer', 120);
        }

        $retryAfter = null;

        try {
            if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
                $retryAfter = max(1, (int)RateLimiter::availableIn($key));
            } else {
                RateLimiter::hit($key, 60);
            }
        } catch (Throwable $e) {
            Log::warning('Rate limiter unavailable; failing open.', [
                'key' => $key,
                'error' => $e->getMessage(),
            ]);
        }

        if ($retryAfter !== null) {
            throw new CapacityException(
                errorCode: ErrorCode::RATE_LIMITED,
                message: 'Too many requests.',
                details: ['retry_after' => $retryAfter],
                headers: ['Retry-After' => (string)$retryAfter],
            );
        }

        return $next($request);
    }
}
