<?php

declare(strict_types=1);

namespace PaySafe\Exception;

/**
 * The response body exceeded the SDK's size limit. Never retried.
 */
class ResponseTooLargeException extends ApiConnectionException
{
}
