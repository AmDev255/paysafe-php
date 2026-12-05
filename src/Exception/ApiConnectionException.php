<?php

declare(strict_types=1);

namespace PaySafe\Exception;

/**
 * No HTTP response was received (DNS, TLS, socket errors).
 */
class ApiConnectionException extends PaySafeException
{
}
