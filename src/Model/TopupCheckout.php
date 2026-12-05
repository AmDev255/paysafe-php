<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class TopupCheckout
{
    public function __construct(public readonly ?string $payToken, public readonly ?string $qr, public readonly ?string $url)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            \is_string($data['pay_token'] ?? null) ? $data['pay_token'] : null,
            \is_string($data['qr'] ?? null) ? $data['qr'] : null,
            \is_string($data['url'] ?? null) ? $data['url'] : null,
        );
    }
}
