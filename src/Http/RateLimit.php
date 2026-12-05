<?php

declare(strict_types=1);

namespace PaySafe\Http;

final class RateLimit
{
    public function __construct(
        public readonly ?int $limit,
        public readonly ?int $remaining,
        public readonly ?int $reset,
    ) {
    }

    /**
     * @param array<string, string> $headers lower-cased header names
     */
    public static function fromHeaders(array $headers): ?self
    {
        $limit = $headers['x-ratelimit-limit'] ?? null;
        $remaining = $headers['x-ratelimit-remaining'] ?? null;
        $reset = $headers['x-ratelimit-reset'] ?? null;
        if ($limit === null && $remaining === null && $reset === null) {
            return null;
        }

        return new self(
            $limit === null ? null : (int) $limit,
            $remaining === null ? null : (int) $remaining,
            $reset === null ? null : (int) $reset,
        );
    }
}
