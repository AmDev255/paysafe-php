<?php

declare(strict_types=1);

namespace PaySafe\Exception;

/**
 * Raised before any network call when the request fails local validation.
 */
class InvalidRequestException extends PaySafeException
{
    public function __construct(string $message, public readonly ?string $param = null)
    {
        parent::__construct($message);
    }
}
