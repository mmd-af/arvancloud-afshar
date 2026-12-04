<?php

namespace App\Enums;

use Symfony\Component\HttpFoundation\Response;

enum ErrorCode: string
{
    case UNKNOWN_CUSTOMER = 'UNKNOWN_CUSTOMER';
    case NOT_IN_CONTRACT = 'NOT_IN_CONTRACT';
    case NOT_FOUND = 'NOT_FOUND';
    case INSUFFICIENT_CAPACITY = 'INSUFFICIENT_CAPACITY';
    case QUOTA_EXCEEDED = 'QUOTA_EXCEEDED';
    case REQUEST_EXPIRED = 'REQUEST_EXPIRED';
    case INVALID_STATE = 'INVALID_STATE';
    case VALIDATION_ERROR = 'VALIDATION_ERROR';
    case IDEMPOTENCY_KEY_REUSED = 'IDEMPOTENCY_KEY_REUSED';
    case RESOURCE_NOT_AVAILABLE_IN_REGION = 'RESOURCE_NOT_AVAILABLE_IN_REGION';
    case LIMIT_PER_REQUEST_EXCEEDED = 'LIMIT_PER_REQUEST_EXCEEDED';
    case RATE_LIMITED = 'RATE_LIMITED';
    case INTERNAL_ERROR = 'INTERNAL_ERROR';

    public function status(): int
    {
        return match ($this) {
            self::UNKNOWN_CUSTOMER => Response::HTTP_UNAUTHORIZED,
            self::NOT_IN_CONTRACT => Response::HTTP_FORBIDDEN,
            self::NOT_FOUND => Response::HTTP_NOT_FOUND,
            self::INSUFFICIENT_CAPACITY,
            self::QUOTA_EXCEEDED,
            self::REQUEST_EXPIRED,
            self::INVALID_STATE => Response::HTTP_CONFLICT,
            self::VALIDATION_ERROR,
            self::IDEMPOTENCY_KEY_REUSED,
            self::RESOURCE_NOT_AVAILABLE_IN_REGION,
            self::LIMIT_PER_REQUEST_EXCEEDED => Response::HTTP_UNPROCESSABLE_ENTITY,
            self::RATE_LIMITED => Response::HTTP_TOO_MANY_REQUESTS,
            self::INTERNAL_ERROR => Response::HTTP_INTERNAL_SERVER_ERROR,
        };
    }
}
