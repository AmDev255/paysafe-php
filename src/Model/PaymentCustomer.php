<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class PaymentCustomer
{
    public function __construct(public readonly string $phone, public readonly ?string $name, public readonly ?string $email)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            \is_string($data['phone'] ?? null) ? $data['phone'] : '',
            \is_string($data['name'] ?? null) ? $data['name'] : null,
            \is_string($data['email'] ?? null) ? $data['email'] : null,
        );
    }
}
