<?php

declare(strict_types=1);

namespace PaySafe\Exception;

use PaySafe\Model\ApiResource;

class PollingTimeoutException extends PaySafeException
{
    public function __construct(string $message, public readonly ?ApiResource $lastSeen = null)
    {
        parent::__construct($message);
    }
}
