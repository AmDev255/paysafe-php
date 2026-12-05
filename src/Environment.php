<?php

declare(strict_types=1);

namespace PaySafe;

use PaySafe\Exception\ConfigurationException;

enum Environment: string
{
    case Test = 'test';
    case Live = 'live';

    public static function fromApiKey(string $apiKey): self
    {
        if (str_starts_with($apiKey, 'paysafe_test_')) {
            return self::Test;
        }
        if (str_starts_with($apiKey, 'paysafe_live_')) {
            return self::Live;
        }

        throw new ConfigurationException('API key must start with paysafe_test_ or paysafe_live_');
    }

    public function isLive(): bool
    {
        return $this === self::Live;
    }
}
