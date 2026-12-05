<?php

declare(strict_types=1);

namespace PaySafe\Tests\Unit;

use PaySafe\Exception\InvalidRequestException;
use PaySafe\Http\RequestOptions;
use PaySafe\Model\Topup;
use PaySafe\Tests\Support\Fixtures;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class TopupsTest extends TestCase
{
    private const ID = 'pay_01KD7Q2M8XN4T6R9V3B5C7E1FH';

    /**
     * @return array<string, mixed>
     */
    private static function topup(string $id = self::ID): array
    {
        return [
            'id' => $id, 'object' => 'topup', 'status' => 'created', 'amount' => 500000, 'currency' => 'TZS',
            'fee' => null, 'net' => null, 'phone' => '+255712345000', 'prompt' => false, 'checkout' => null,
            'reference' => 'FLOAT-DEC-03', 'description' => 'Balance top-up', 'failure' => null, 'livemode' => false,
            'expires_at' => '2026-12-03T10:30:00.000Z', 'succeeded_at' => null,
            'created_at' => '2026-12-03T10:00:00.000Z', 'updated_at' => '2026-12-03T10:00:00.000Z',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function body(): array
    {
        return ['amount' => 500000, 'phone' => '+255712345000', 'prompt' => false, 'reference' => 'FLOAT-DEC-03'];
    }

    public function testCreateSendsDocumentedRequest(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(202, self::topup());
        $topup = $client->topups->create(self::body(), RequestOptions::idempotencyKey('topup-1'));

        $request = $http->last();
        self::assertSame('POST', $request->getMethod());
        self::assertSame('/v1/topups', $request->getUri()->getPath());
        self::assertSame('topup-1', $request->getHeaderLine('Idempotency-Key'));
        self::assertSame(self::body(), $http->lastBody());
        self::assertInstanceOf(Topup::class, $topup);
        self::assertSame(self::ID, $topup->id);
        self::assertNull($topup->checkout);
        self::assertNull($topup->fee);
        self::assertFalse($topup->prompt);
    }

    public function testCreateGeneratesIdempotencyKeyAndOmitsPrompt(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(202, self::topup());
        $client->topups->create(['amount' => 5000, 'phone' => '+255712345000']);
        self::assertNotSame('', $http->last()->getHeaderLine('Idempotency-Key'));
        self::assertArrayNotHasKey('prompt', $http->lastBody());
    }

    /**
     * @return iterable<string, array{array<string, mixed>}>
     */
    public static function invalidParams(): iterable
    {
        yield 'amount too low' => [['amount' => 999] + self::body()];
        yield 'amount too high' => [['amount' => 10000001] + self::body()];
        yield 'bad phone' => [['phone' => '0712345000'] + self::body()];
        yield 'bad prompt' => [['prompt' => 'yes'] + self::body()];
        yield 'bad currency' => [['currency' => 'USD'] + self::body()];
        yield 'long reference' => [['reference' => str_repeat('x', 121)] + self::body()];
        yield 'long description' => [['description' => str_repeat('x', 256)] + self::body()];
        yield 'expiry too short' => [['expires_in' => 59] + self::body()];
        yield 'expiry too long' => [['expires_in' => 86401] + self::body()];
        yield 'missing phone' => [['amount' => 5000]];
    }

    /**
     * @param array<string, mixed> $params
     */
    #[DataProvider('invalidParams')]
    public function testCreateValidatesBeforeSending(array $params): void
    {
        [$client, $http] = Fixtures::client();
        try {
            $client->topups->create($params);
            self::fail('Expected InvalidRequestException');
        } catch (InvalidRequestException) {
            self::assertCount(0, $http->requests);
        }
    }

    public function testGetExposesCheckout(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, ['status' => 'requires_action', 'checkout' => ['pay_token' => '80008000', 'qr' => '000201010212', 'url' => null]] + self::topup());
        $topup = $client->topups->get(self::ID);

        $request = $http->last();
        self::assertSame('GET', $request->getMethod());
        self::assertSame('/v1/topups/' . self::ID, $request->getUri()->getPath());
        self::assertFalse($request->hasHeader('Idempotency-Key'));
        self::assertNotNull($topup->checkout);
        self::assertSame('80008000', $topup->checkout->payToken);
        self::assertNull($topup->checkout->url);
    }

    public function testGetRejectsBadId(): void
    {
        [$client, $http] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        try {
            $client->topups->get('../payments');
        } finally {
            self::assertCount(0, $http->requests);
        }
    }

    public function testListAutoPages(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, ['object' => 'list', 'data' => [self::topup('pay_1')], 'has_more' => true, 'next_cursor' => 'c2']);
        $http->json(200, ['object' => 'list', 'data' => [self::topup('pay_2')], 'has_more' => false, 'next_cursor' => null]);

        $page = $client->topups->list(['limit' => 1]);
        $ids = [];
        foreach ($page->autoPagingIterator() as $topup) {
            self::assertInstanceOf(Topup::class, $topup);
            $ids[] = $topup->id;
        }
        self::assertSame(['pay_1', 'pay_2'], $ids);
        self::assertSame('/v1/topups', $http->requests[0]->getUri()->getPath());
        self::assertSame('cursor=c2&limit=1', $http->requests[1]->getUri()->getQuery());
    }
}
