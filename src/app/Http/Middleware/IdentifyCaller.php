<?php

namespace App\Http\Middleware;

use App\Contracts\Repositories\CustomerRepositoryInterface;
use App\Enums\ErrorCode;
use App\Exceptions\CapacityException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

readonly class IdentifyCaller
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
    )
    {
    }

    public function handle(Request $request, Closure $next): Response
    {
        $configuredKey = config('capacity.internal_key');
        $providedKey = $request->header('X-Internal-Key');
        $isInternal = is_string($configuredKey)
            && $configuredKey !== ''
            && is_string($providedKey)
            && hash_equals($configuredKey, $providedKey);

        $rawCustomerId = $request->header('X-Customer-Id');
        $customerId = null;

        if ($rawCustomerId !== null && $rawCustomerId !== '') {
            if (!is_string($rawCustomerId) || !ctype_digit($rawCustomerId) || (int)$rawCustomerId <= 0) {
                throw new CapacityException(
                    ErrorCode::UNKNOWN_CUSTOMER,
                    'Unknown customer.',
                );
            }

            $customer = $this->customers->findById((int)$rawCustomerId);

            if ($customer === null) {
                throw new CapacityException(
                    ErrorCode::UNKNOWN_CUSTOMER,
                    'Unknown customer.',
                );
            }

            $customerId = $customer->id;
        } elseif (!$isInternal) {
            throw new CapacityException(
                ErrorCode::UNKNOWN_CUSTOMER,
                'Missing or unknown customer.',
            );
        }

        $request->attributes->set('caller_customer_id', $customerId);
        $request->attributes->set('caller_is_internal', $isInternal);

        return $next($request);
    }
}
