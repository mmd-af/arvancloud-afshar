<?php

namespace App\Exceptions;

use App\Enums\ErrorCode;
use RuntimeException;
use Throwable;

class CapacityException extends RuntimeException
{
    /**
     * @param array<string, mixed> $details
     */
    public function __construct(
        public readonly ErrorCode $errorCode,
        string                    $message,
        public readonly array     $details = [],
        ?Throwable                $previous = null,
    )
    {
        parent::__construct($message, 0, $previous);
    }
}
