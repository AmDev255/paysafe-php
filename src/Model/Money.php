<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Money
{
    public function __construct(public readonly int $amount, public readonly string $currency)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(\is_int($data['amount'] ?? null) ? $data['amount'] : 0, \is_string($data['currency'] ?? null) ? $data['currency'] : 'TZS');
    }
}
