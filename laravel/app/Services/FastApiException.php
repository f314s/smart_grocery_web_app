<?php

namespace App\Services;

use RuntimeException;

/**
 * Thrown by FastApiClient when the FastAPI service returns a
 * non-2xx response (or is unreachable).
 *
 * Carries the upstream `detail` message verbatim so it can be
 * surfaced in the UI without leaking as a 500.
 */
class FastApiException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 0,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
