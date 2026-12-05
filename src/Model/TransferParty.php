<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class TransferParty
{
    public function __construct(public readonly ?string $handle, public readonly string $name, public readonly string $organization, public readonly bool $verified)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            \is_string($data['handle'] ?? null) ? $data['handle'] : null,
            \is_string($data['name'] ?? null) ? $data['name'] : '',
            \is_string($data['organization'] ?? null) ? $data['organization'] : '',
            (bool) ($data['verified'] ?? false),
        );
    }
}
