<?php

declare(strict_types=1);

namespace PaySafe\Tests\Unit;

use PaySafe\Client;
use PaySafe\Environment;
use PaySafe\Exception\ConfigurationException;
use PaySafe\Tests\Support\FakeHttpClient;
use PaySafe\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class ClientTest extends TestCase
{
    /** @var array<string, string|false> */
    private array $savedEnv = [];

    protected function setUp(): void
    {
        foreach (['PAYSAFE_SECRET_KEY', 'PAYSAFE_BASE_URL'] as $name) {
            $this->savedEnv[$name] = getenv($name);
        }
    }

    protected function tearDown(): void
    {
        foreach ($this->savedEnv as $name => $value) {
            putenv($value === false ? $name : $name . '=' . $value);
        }
    }

    public function testEnvironmentComesFromTheKeyPrefix(): void
    {
        $test = new Client(apiKey: Fixtures::TEST_KEY, httpClient: new FakeHttpClient());
        self::assertSame(Environment::Test, $test->environment);
        self::assertFalse($test->environment->isLive());

        $live = new Client(apiKey: 'paysafe_live_9f2Kx7Qm3Rt8Vw2Yz5Ab1Cd4Ef6Gh9Jk', httpClient: new FakeHttpClient());
        self::assertSame(Environment::Live, $live->environment);
    }

    public function testUnknownKeyPrefixIsRejected(): void
    {
        $this->expectException(ConfigurationException::class);
        new Client(apiKey: 'sk_test_abc', httpClient: new FakeHttpClient());
    }

    public function testMissingKeyIsRejected(): void
    {
        putenv('PAYSAFE_SECRET_KEY');
        $this->expectException(ConfigurationException::class);
        new Client(httpClient: new FakeHttpClient());
    }

    public function testKeyAndBaseUrlAreReadFromTheEnvironment(): void
    {
        putenv('PAYSAFE_SECRET_KEY=' . Fixtures::TEST_KEY);
        putenv('PAYSAFE_BASE_URL=http://127.0.0.1:8088/v1');
        try {
            $http = new FakeHttpClient();
            $http->json(200, Fixtures::load('getBalance')['responses']['200']['body']);
            $client = new Client(httpClient: $http);
            $client->balance->get();
            self::assertSame('http://127.0.0.1:8088/v1/balance', (string) $http->last()->getUri());
        } finally {
            putenv('PAYSAFE_SECRET_KEY');
            putenv('PAYSAFE_BASE_URL');
        }
    }

    public function testRequestCarriesTheStandardHeaders(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, Fixtures::load('getBalance')['responses']['200']['body']);
        $client->balance->get();
        $request = $http->last();
        self::assertSame('Bearer ' . Fixtures::TEST_KEY, $request->getHeaderLine('Authorization'));
        self::assertSame('application/json', $request->getHeaderLine('Accept'));
        self::assertStringStartsWith('paysafe-php/' . Client::VERSION, $request->getHeaderLine('User-Agent'));
        self::assertSame('', $request->getHeaderLine('Content-Type'));
    }

    public function testApiVersionHeaderIsSentWhenConfigured(): void
    {
        $http = new FakeHttpClient();
        $http->json(200, Fixtures::load('getBalance')['responses']['200']['body']);
        $client = new Client(apiKey: Fixtures::TEST_KEY, apiVersion: '2026-09-07', httpClient: $http);
        $client->balance->get();
        self::assertSame('2026-09-07', $http->last()->getHeaderLine('PaySafe-Version'));
    }

    public function testLowLevelRequestEscapeHatch(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, ['object' => 'balance', 'livemode' => false, 'available' => [], 'pending' => []], ['X-RateLimit-Limit' => '50', 'X-RateLimit-Remaining' => '49', 'X-RateLimit-Reset' => '1788775205']);
        $response = $client->request('get', 'v1/balance');
        self::assertSame(200, $response->statusCode);
        self::assertSame('req_01J7A9Q0K3M4N5P6R7S8T9V0W1', $response->requestId());
        self::assertSame(49, $response->rateLimit()?->remaining);
        self::assertFalse($response->idempotentReplayed());
    }

    public function testLoggerReceivesOneRecordPerAttemptWithoutSecrets(): void
    {
        $records = [];
        $http = new FakeHttpClient();
        $http->json(200, Fixtures::load('getBalance')['responses']['200']['body']);
        $client = new Client(apiKey: Fixtures::TEST_KEY, httpClient: $http, logger: function (array $record) use (&$records): void {
            $records[] = $record;
        });
        $client->balance->get();
        self::assertCount(1, $records);
        self::assertSame('GET', $records[0]['method']);
        self::assertSame('/v1/balance', $records[0]['path']);
        self::assertSame(200, $records[0]['status']);
        self::assertStringNotContainsString(Fixtures::TEST_KEY, json_encode($records, JSON_THROW_ON_ERROR));
    }
}
