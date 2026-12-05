<?php

declare(strict_types=1);

namespace PaySafe\Tests\Contract;

use PaySafe\Client;
use PaySafe\Exception\ApiException;
use PaySafe\Http\RequestOptions;
use PaySafe\Model\ApiResource;
use PaySafe\Model\Page;
use PaySafe\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Drives every operation from the shared fixtures: the request the SDK builds must match the fixture's
 * method, path, query, headers and body, and the fixture's success response must parse into the model.
 */
final class ContractTest extends TestCase
{
    private const ID = 'pay_01J7A9Q0K3M4N5P6R7S8T9V0W1';
    private const KEY = 'order-8812-attempt-1';

    /**
     * @return array<string, \Closure(Client, array<string, mixed>): mixed>
     */
    private static function calls(): array
    {
        $opts = RequestOptions::idempotencyKey(self::KEY);

        return [
            'createPayment' => fn (Client $c, array $f) => $c->payments->create($f['body'], $opts),
            'listPayments' => fn (Client $c, array $f) => $c->payments->list($f['query']),
            'getPayment' => fn (Client $c, array $f) => $c->payments->get(self::ID),
            'cancelPayment' => fn (Client $c, array $f) => $c->payments->cancel(self::ID, $f['body'], $opts),
            'createPaymentLink' => fn (Client $c, array $f) => $c->paymentLinks->create($f['body']),
            'listPaymentLinks' => fn (Client $c, array $f) => $c->paymentLinks->list($f['query']),
            'getPaymentLink' => fn (Client $c, array $f) => $c->paymentLinks->get(self::ID),
            'updatePaymentLink' => fn (Client $c, array $f) => $c->paymentLinks->update(self::ID, $f['body']),
            'createControlNumber' => fn (Client $c, array $f) => $c->controlNumbers->create($f['body']),
            'listControlNumbers' => fn (Client $c, array $f) => $c->controlNumbers->list($f['query']),
            'getControlNumber' => fn (Client $c, array $f) => $c->controlNumbers->get(self::ID),
            'cancelControlNumber' => fn (Client $c, array $f) => $c->controlNumbers->cancel(self::ID, $f['body']['reason']),
            'createRefund' => fn (Client $c, array $f) => $c->refunds->create($f['body'], $opts),
            'listRefunds' => fn (Client $c, array $f) => $c->refunds->list($f['query']),
            'getRefund' => fn (Client $c, array $f) => $c->refunds->get(self::ID),
            'getBalance' => fn (Client $c, array $f) => $c->balance->get(),
            'listTransactions' => fn (Client $c, array $f) => $c->balance->transactions($f['query']),
            'listCustomers' => fn (Client $c, array $f) => $c->customers->list($f['query']),
            'getCustomer' => fn (Client $c, array $f) => $c->customers->get(self::ID),
            'createTransfer' => fn (Client $c, array $f) => $c->transfers->create($f['body'], $opts),
            'listTransfers' => fn (Client $c, array $f) => $c->transfers->list($f['query']),
            'getTransfer' => fn (Client $c, array $f) => $c->transfers->get(self::ID),
            'listWebhookEndpoints' => fn (Client $c, array $f) => $c->webhookEndpoints->list(),
            'createWebhookEndpoint' => fn (Client $c, array $f) => $c->webhookEndpoints->create($f['body']),
            'getWebhookEndpoint' => fn (Client $c, array $f) => $c->webhookEndpoints->get(self::ID),
            'updateWebhookEndpoint' => fn (Client $c, array $f) => $c->webhookEndpoints->update(self::ID, $f['body']),
            'deleteWebhookEndpoint' => fn (Client $c, array $f) => $c->webhookEndpoints->delete(self::ID),
            'listEvents' => fn (Client $c, array $f) => $c->events->list($f['query']),
            'getEvent' => fn (Client $c, array $f) => $c->events->get(self::ID),
        ];
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function operations(): iterable
    {
        foreach (Fixtures::load('index')['operations'] as $op) {
            yield $op['operationId'] => [$op['operationId']];
        }
    }

    public function testEveryOperationInTheContractHasACall(): void
    {
        $expected = array_map(fn (array $op): string => $op['operationId'], Fixtures::load('index')['operations']);
        sort($expected);
        $actual = array_keys(self::calls());
        sort($actual);
        self::assertSame($expected, $actual);
    }

    #[DataProvider('operations')]
    public function testRequestMatchesFixtureAndSuccessResponseParses(string $operationId): void
    {
        $fixture = Fixtures::load($operationId);
        $successCode = (string) array_key_first(array_filter($fixture['responses'], fn (string $code): bool => str_starts_with($code, '2'), ARRAY_FILTER_USE_KEY));
        $success = $fixture['responses'][$successCode];

        [$client, $http] = Fixtures::client();
        $http->json((int) $successCode, $success['body'], $success['headers']);
        $result = (self::calls()[$operationId])($client, $fixture);
        $request = $http->last();

        self::assertSame($fixture['method'], $request->getMethod());
        self::assertSame($fixture['resolvedPath'], $request->getUri()->getPath());
        parse_str($request->getUri()->getQuery(), $query);
        $expectedQuery = array_map(fn ($v): string => \is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, array_filter($fixture['query'], fn ($v): bool => $v !== null));
        self::assertEquals($expectedQuery, $query);
        self::assertSame('Bearer ' . Fixtures::TEST_KEY, $request->getHeaderLine('Authorization'));
        if (isset($fixture['headers']['Idempotency-Key'])) {
            self::assertSame(self::KEY, $request->getHeaderLine('Idempotency-Key'));
        } else {
            self::assertFalse($request->hasHeader('Idempotency-Key'));
        }
        if ($fixture['body'] !== null) {
            self::assertSame('application/json', $request->getHeaderLine('Content-Type'));
            self::assertEquals($fixture['body'], json_decode((string) $request->getBody(), true));
        } else {
            self::assertSame('', (string) $request->getBody());
        }

        if ($success['body'] === null) {
            self::assertNull($result);
        } elseif (($success['body']['object'] ?? null) === 'list' && $operationId !== 'listWebhookEndpoints') {
            self::assertInstanceOf(Page::class, $result);
            self::assertCount(\count($success['body']['data']), $result);
            self::assertSame($success['body']['has_more'], $result->hasMore);
            self::assertSame($success['body']['next_cursor'], $result->nextCursor);
            foreach ($result as $item) {
                self::assertInstanceOf(ApiResource::class, $item);
                self::assertNotSame('', $item->get('id'));
            }
        } elseif ($operationId === 'listWebhookEndpoints') {
            self::assertIsArray($result);
            self::assertCount(\count($success['body']['data']), $result);
        } else {
            self::assertInstanceOf(ApiResource::class, $result);
            self::assertSame($success['body'], $result->toArray());
            self::assertSame($success['body']['id'] ?? null, $result->get('id'));
            self::assertSame('req_01J7A9Q0K3M4N5P6R7S8T9V0W1', $result->requestId());
            foreach ($success['body'] as $field => $value) {
                $property = lcfirst(str_replace('_', '', ucwords($field, '_')));
                if (property_exists($result, $property) && (\is_scalar($value) || $value === null) && $field !== 'object') {
                    self::assertSame($value, $result->{$property}, \sprintf('%s.%s', $operationId, $property));
                }
            }
        }
    }

    #[DataProvider('operations')]
    public function testEveryDocumentedErrorResponseRaisesTheMappedException(string $operationId): void
    {
        $fixture = Fixtures::load($operationId);
        foreach ($fixture['responses'] as $code => $response) {
            if (str_starts_with((string) $code, '2')) {
                continue;
            }
            [$client, $http] = Fixtures::client(0);
            $http->json((int) $code, $response['body'], $response['headers']);
            try {
                (self::calls()[$operationId])($client, $fixture);
                self::fail(\sprintf('%s %s should raise', $operationId, $code));
            } catch (ApiException $e) {
                self::assertSame((int) $code, $e->statusCode, $operationId);
                self::assertSame($response['code'], $e->errorCode, $operationId);
                self::assertSame($response['body']['error']['request_id'], $e->requestId);
                self::assertSame($response['body']['error']['doc_url'] ?? null, $e->docUrl);
                if (isset($response['headers']['Retry-After'])) {
                    self::assertSame((int) $response['headers']['Retry-After'], $e->retryAfter);
                }
            }
        }
    }
}
