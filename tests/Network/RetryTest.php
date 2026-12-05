<?php

declare(strict_types=1);

namespace PaySafe\Tests\Network;

use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use PaySafe\Client;
use PaySafe\Exception\ApiConnectionException;
use PaySafe\Exception\ApiException;
use PaySafe\Exception\ApiTimeoutException;
use PaySafe\Exception\IdempotencyConflictException;
use PaySafe\Exception\InternalException;
use PaySafe\Exception\PaySafeException;
use PaySafe\Exception\ProviderException;
use PaySafe\Exception\ValidationException;
use PaySafe\Http\RequestOptions;
use PaySafe\Model\ApiResource;
use PaySafe\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class RetryTest extends TestCase
{
    private const ERRORS = [
        'ApiError' => ApiException::class,
        'ApiConnectionError' => ApiConnectionException::class,
        'IdempotencyConflictError' => IdempotencyConflictException::class,
        'ValidationError' => ValidationException::class,
        'InternalError' => InternalException::class,
        'ProviderError' => ProviderException::class,
    ];

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function scenarios(): iterable
    {
        foreach (Fixtures::load('retry-scenarios')['scenarios'] as $scenario) {
            yield $scenario['name'] => [$scenario];
        }
    }

    /**
     * @param array<string, mixed> $scenario
     */
    #[DataProvider('scenarios')]
    public function testScenario(array $scenario): void
    {
        $fixture = Fixtures::load($scenario['request']);
        [$client, $http, $sleeper] = Fixtures::client();
        $successCode = (string) array_key_first(array_filter($fixture['responses'], fn (string $c): bool => str_starts_with($c, '2'), ARRAY_FILTER_USE_KEY));
        foreach ($scenario['sequence'] as $step) {
            if (!empty($step['networkError'])) {
                $http->queue(new ConnectException('Connection refused', new Request('GET', 'https://api.test.invalid')));
            } elseif (!empty($step['timeout'])) {
                $http->queue(new ConnectException('cURL error 28: Operation timed out', new Request('GET', 'https://api.test.invalid'), null, ['errno' => 28]));
            } elseif (isset($step['rawBody'])) {
                $http->queue(new Response($step['status'], ['Content-Type' => 'text/html'], $step['rawBody']));
            } elseif ($step['status'] < 300) {
                $http->json($step['status'], $fixture['responses'][$successCode]['body'], ($step['headers'] ?? []) + $fixture['responses'][$successCode]['headers']);
            } else {
                $code = $step['code'] ?? 'internal_error';
                $http->json($step['status'], ['error' => ['code' => $code, 'message' => $code, 'request_id' => 'req_x']], $step['headers'] ?? []);
            }
        }

        $expect = $scenario['expect'];
        $result = null;
        try {
            $result = $this->call($client, $scenario['request'], $fixture);
            self::assertArrayNotHasKey('error', $expect, 'expected ' . ($expect['error'] ?? '') . ' but the call succeeded');
            self::assertSame('success', $expect['result'] ?? 'success');
        } catch (PaySafeException $e) {
            self::assertArrayHasKey('error', $expect, 'unexpected ' . $e::class . ': ' . $e->getMessage());
            self::assertInstanceOf(self::ERRORS[$expect['error']], $e);
            if (isset($expect['code'])) {
                self::assertInstanceOf(ApiException::class, $e);
                self::assertSame($expect['code'], $e->errorCode);
            }
        }

        self::assertCount($expect['attempts'], $http->requests, 'attempt count');
        self::assertSame(0, $http->pending(), 'every queued response consumed');
        if (!empty($expect['sameIdempotencyKey'])) {
            $keys = array_unique(array_map(fn ($r): string => $r->getHeaderLine('Idempotency-Key'), $http->requests));
            self::assertCount(1, $keys);
            self::assertNotSame('', $keys[0]);
        }
        if (isset($expect['sleptAtLeastMs'])) {
            self::assertGreaterThanOrEqual($expect['sleptAtLeastMs'], $sleeper->total());
        }
        if (isset($expect['idempotentReplayed'])) {
            self::assertInstanceOf(ApiResource::class, $result);
            self::assertSame($expect['idempotentReplayed'], $result->lastResponse?->idempotentReplayed());
        }
    }

    public function testTimeoutIsDistinguishedFromOtherConnectionErrors(): void
    {
        [$client, $http] = Fixtures::client(0);
        $http->queue(new ConnectException('cURL error 28: Operation timed out', new Request('GET', 'https://api.test.invalid'), null, ['errno' => 28]));
        $this->expectException(ApiTimeoutException::class);
        $client->balance->get();
    }

    public function testPerRequestMaxRetriesOverridesTheClientDefault(): void
    {
        [$client, $http] = Fixtures::client(4);
        $http->json(503, ['error' => ['code' => 'service_unavailable', 'message' => 'x', 'request_id' => 'r']]);
        try {
            $client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712340000']], new RequestOptions(idempotencyKey: 'k-1', maxRetries: 0));
            self::fail('expected an exception');
        } catch (ApiException $e) {
            self::assertSame(503, $e->statusCode);
        }
        self::assertCount(1, $http->requests);
    }

    public function testGeneratedIdempotencyKeyIsExposedAndReused(): void
    {
        [$client, $http] = Fixtures::client();
        $success = Fixtures::load('createPayment')['responses']['202'];
        $http->json(500, ['error' => ['code' => 'internal_error', 'message' => 'x', 'request_id' => 'r']]);
        $http->json(202, $success['body'], $success['headers']);
        $payment = $client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712340000']]);
        $key = $payment->lastResponse?->idempotencyKey;
        self::assertMatchesRegularExpression('/^[0-9a-f-]{36}$/', (string) $key);
        self::assertSame($key, $http->requests[0]->getHeaderLine('Idempotency-Key'));
        self::assertSame($key, $http->requests[1]->getHeaderLine('Idempotency-Key'));
    }

    /**
     * @param array<string, mixed> $fixture
     */
    private function call(Client $client, string $operationId, array $fixture): mixed
    {
        return match ($operationId) {
            'getBalance' => $client->balance->get(),
            'getPayment' => $client->payments->get('pay_01J7A9Q0K3M4N5P6R7S8T9V0W1'),
            'listPayments' => $client->payments->list(),
            'createPayment' => $client->payments->create($fixture['minimalBody']),
            'createRefund' => $client->refunds->create($fixture['minimalBody']),
            'createWebhookEndpoint' => $client->webhookEndpoints->create($fixture['minimalBody']),
            default => throw new \LogicException('unsupported operation in scenario: ' . $operationId),
        };
    }
}
