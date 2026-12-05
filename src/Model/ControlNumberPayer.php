<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class ControlNumberPayer
{
    public function __construct(public readonly string $name, public readonly ?string $phone, public readonly ?string $email, public readonly ?string $reference)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            \is_string($data['name'] ?? null) ? $data['name'] : '',
            \is_string($data['phone'] ?? null) ? $data['phone'] : null,
            \is_string($data['email'] ?? null) ? $data['email'] : null,
            \is_string($data['reference'] ?? null) ? $data['reference'] : null,
        );
    }
}
