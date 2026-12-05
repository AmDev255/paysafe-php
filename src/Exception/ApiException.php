<?php

declare(strict_types=1);

namespace PaySafe\Exception;

use PaySafe\Http\RateLimit;

/**
 * Any non-2xx response from the API. Subclasses exist for every documented error code.
 */
class ApiException extends PaySafeException
{
    /**
     * @param array<string, mixed>|null $details
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly string $errorCode,
        string $message,
        public readonly ?string $requestId = null,
        public readonly ?string $param = null,
        public readonly ?array $details = null,
        public readonly ?string $docUrl = null,
        public readonly array $headers = [],
        public readonly ?int $retryAfter = null,
        public readonly ?RateLimit $rateLimit = null,
    ) {
        parent::__construct($message);
    }

    public function isRetryable(): bool
    {
        if ($this->statusCode === 429 || $this->statusCode === 503) {
            return true;
        }
        if ($this->errorCode === 'idempotency_in_progress') {
            return true;
        }

        return $this->statusCode >= 500 && $this->errorCode !== 'provider_error';
    }

    public function __toString(): string
    {
        return \sprintf('%s (%d) %s [%s]', $this->errorCode, $this->statusCode, $this->getMessage(), $this->requestId ?? 'no request id');
    }
}
