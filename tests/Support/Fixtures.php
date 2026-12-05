<?php

declare(strict_types=1);

namespace PaySafe\Tests\Support;

use PaySafe\Client;

final class Fixtures
{
    public const TEST_KEY = 'paysafe_test_9f2Kx7Qm3Rt8Vw2Yz5Ab1Cd4Ef6Gh9Jk';

    /**
     * @return array<string, mixed>
     */
    public static function load(string $name): array
    {
        $path = __DIR__ . '/../fixtures/' . $name . '.json';
        $raw = file_get_contents($path);
        if ($raw === false) {
            throw new \RuntimeException('Missing fixture ' . $name);
        }
        $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!\is_array($decoded)) {
            throw new \RuntimeException('Fixture is not an object: ' . $name);
        }

        return $decoded;
    }

    /**
     * @return array{0: Client, 1: FakeHttpClient, 2: NoSleep}
     */
    public static function client(int $maxRetries = 4): array
    {
        $http = new FakeHttpClient();
        $sleeper = new NoSleep();
        $client = new Client(apiKey: self::TEST_KEY, baseUrl: 'https://api.test.invalid', maxRetries: $maxRetries, httpClient: $http, sleeper: $sleeper);

        return [$client, $http, $sleeper];
    }
}
