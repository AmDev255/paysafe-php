<?php

declare(strict_types=1);

namespace PaySafe\Http;

final class ApiResponse
{
    /**
     * @param array<string, string> $headers lower-cased header names
     * @param array<string, mixed>|null $body decoded JSON body, null for 204 or empty bodies
     */
    public function __construct(
        public readonly int $statusCode,
        public readonly array $headers,
        public readonly ?array $body,
        public readonly string $rawBody,
        public readonly ?string $idempotencyKey = null,
    ) {
    }

    public function requestId(): ?string
    {
        return $this->headers['x-request-id'] ?? null;
    }

    public function rateLimit(): ?RateLimit
    {
        return RateLimit::fromHeaders($this->headers);
    }

    public function idempotentReplayed(): bool
    {
        return ($this->headers['idempotent-replayed'] ?? '') === 'true';
    }

    public function retryAfter(): ?int
    {
        $value = $this->headers['retry-after'] ?? null;
        if ($value === null) {
            return null;
        }
        if (ctype_digit($value)) {
            return (int) $value;
        }
        $at = strtotime($value);

        return $at === false ? null : max(0, $at - time());
    }
}
