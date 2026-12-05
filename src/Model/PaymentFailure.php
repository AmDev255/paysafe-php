<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class PaymentFailure
{
    public function __construct(public readonly ?string $code, public readonly ?string $message)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(\is_string($data['code'] ?? null) ? $data['code'] : null, \is_string($data['message'] ?? null) ? $data['message'] : null);
    }
}
