<?php

declare(strict_types=1);

namespace PaySafe\Http;

use PaySafe\Util\Validate;

final class RequestOptions
{
    /**
     * @param array<string, string> $headers
     */
    public function __construct(
        public readonly ?string $idempotencyKey = null,
        public readonly ?string $requestId = null,
        public readonly ?int $maxRetries = null,
        public readonly array $headers = [],
    ) {
        if ($idempotencyKey !== null) {
            Validate::idempotencyKey($idempotencyKey);
        }
        if ($requestId !== null) {
            Validate::requestId($requestId);
        }
        if ($maxRetries !== null && $maxRetries < 0) {
            throw new \PaySafe\Exception\InvalidRequestException('maxRetries must be zero or more');
        }
        Validate::headers($headers);
    }

    public static function idempotencyKey(string $key): self
    {
        return new self(idempotencyKey: $key);
    }

    public function withIdempotencyKey(string $key): self
    {
        return new self($key, $this->requestId, $this->maxRetries, $this->headers);
    }
}
