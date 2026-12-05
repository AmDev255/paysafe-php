<?php

declare(strict_types=1);

namespace PaySafe\Exception;

class InsufficientFundsException extends ApiException
{
    public function available(): ?int
    {
        $value = $this->details['available'] ?? null;

        return \is_int($value) ? $value : null;
    }

    public function requested(): ?int
    {
        $value = $this->details['requested'] ?? null;

        return \is_int($value) ? $value : null;
    }
}
