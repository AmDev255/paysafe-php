<?php

declare(strict_types=1);

namespace PaySafe\Tests\Unit;

use GuzzleHttp\Psr7\Response;
use PaySafe\Client;
use PaySafe\Exception\ApiConnectionException;
use PaySafe\Exception\ApiException;
use PaySafe\Exception\ConfigurationException;
use PaySafe\Exception\InvalidRequestException;
use PaySafe\Http\RequestOptions;
use PaySafe\Tests\Support\FakeHttpClient;
use PaySafe\Tests\Support\Fixtures;
use PaySafe\Webhook;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SecurityTest extends TestCase
{
    /**
     * @return iterable<string, array{string}>
     */
    public static function badIds(): iterable
    {
        yield 'path traversal' => ['../balance'];
        yield 'slash' => ['pay_1/cancel'];
        yield 'query' => ['pay_1?limit=1'];
        yield 'fragment' => ['pay_1#x'];
        yield 'percent' => ['pay%2F1'];
        yield 'space' => ['pay 1'];
        yield 'newline' => ["pay_1\n"];
        yield 'empty' => [''];
        yield 'too long' => [str_repeat('a', 65)];
    }

    #[DataProvider('badIds')]
    public function testIdsThatCouldChangeThePathAreRejected(string $id): void
    {
        [$client, $http] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        try {
            $client->payments->get($id);
        } finally {
            self::assertSame([], $http->requests, 'no request may be sent');
        }
    }

    public function testIdsAreEncodedInThePath(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, Fixtures::load('getPayment')['responses']['200']['body']);
        $client->payments->get('pay_01J7A9Q0K3M4N5P6R7S8T9V0W1');
        self::assertSame('https://api.test.invalid/v1/payments/pay_01J7A9Q0K3M4N5P6R7S8T9V0W1', (string) $http->last()->getUri());
    }

    public function testQueryValuesAreEncoded(): void
    {
        [$client, $http] = Fixtures::client();
        $http->json(200, Fixtures::load('listPayments')['responses']['200']['body']);
        $client->payments->list(['reference' => 'order&x=1 #2', 'limit' => 5]);
        self::assertSame('reference=order%26x%3D1%20%232&limit=5', $http->last()->getUri()->getQuery());
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badHeaderValues(): iterable
    {
        yield 'crlf' => ["abc\r\nX-Injected: 1"];
        yield 'lf' => ["abc\nX-Injected: 1"];
        yield 'nul' => ["abc\0"];
    }

    #[DataProvider('badHeaderValues')]
    public function testHeaderInjectionIsRejected(string $value): void
    {
        $this->expectException(InvalidRequestException::class);
        new RequestOptions(headers: ['X-Custom' => $value]);
    }

    public function testIdempotencyKeyWithControlCharactersIsRejected(): void
    {
        $this->expectException(InvalidRequestException::class);
        new RequestOptions(idempotencyKey: "key\r\nX-Injected: 1");
    }

    public function testRequestIdFormatIsEnforced(): void
    {
        $this->expectException(InvalidRequestException::class);
        new RequestOptions(requestId: 'bad id');
    }

    public function testAuthorizationHeaderCannotBeOverridden(): void
    {
        $this->expectException(InvalidRequestException::class);
        new RequestOptions(headers: ['authorization' => 'Bearer other']);
    }

    /**
     * @return iterable<string, array{string}>
     */
    public static function badBaseUrls(): iterable
    {
        yield 'plain http to a remote host' => ['http://api.paysafe.co.tz'];
        yield 'credentials' => ['https://user:pass@api.paysafe.co.tz'];
        yield 'query' => ['https://api.paysafe.co.tz/?x=1'];
        yield 'fragment' => ['https://api.paysafe.co.tz/#x'];
        yield 'not a url' => ['api.paysafe.co.tz'];
        yield 'whitespace' => ["https://api.paysafe.co.tz\n"];
        yield 'ftp' => ['ftp://api.paysafe.co.tz'];
    }

    #[DataProvider('badBaseUrls')]
    public function testUnsafeBaseUrlsAreRejected(string $url): void
    {
        $this->expectException(ConfigurationException::class);
        new Client(apiKey: Fixtures::TEST_KEY, baseUrl: $url, httpClient: new FakeHttpClient());
    }

    public function testPlainHttpIsAllowedForLoopbackOrWithExplicitOptIn(): void
    {
        $a = new Client(apiKey: Fixtures::TEST_KEY, baseUrl: 'http://localhost:8088', httpClient: new FakeHttpClient());
        $b = new Client(apiKey: Fixtures::TEST_KEY, baseUrl: 'http://api.internal', httpClient: new FakeHttpClient(), allowInsecureHttp: true);
        self::assertSame($a->environment, $b->environment);
    }

    public function testApiKeyWithWhitespaceIsRejected(): void
    {
        $this->expectException(ConfigurationException::class);
        new Client(apiKey: Fixtures::TEST_KEY . "\n", httpClient: new FakeHttpClient());
    }

    public function testRedirectsAreNeverFollowed(): void
    {
        [$client, $http] = Fixtures::client();
        $http->queue(new Response(302, ['Location' => 'https://evil.invalid/steal']));
        try {
            $client->balance->get();
            self::fail('expected an exception');
        } catch (ApiException $e) {
            self::assertSame('unexpected_redirect', $e->errorCode);
            self::assertSame(302, $e->statusCode);
        }
        self::assertCount(1, $http->requests);
    }

    public function testOversizedBodiesAreRejectedBeforeSending(): void
    {
        [$client, $http] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        try {
            $client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712340000'], 'description' => str_repeat('a', 255), 'metadata' => ['big' => str_repeat('b', 70000)]]);
        } finally {
            self::assertSame([], $http->requests);
        }
    }

    public function testMetadataMustBeASmallObject(): void
    {
        [$client] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        $client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712340000'], 'metadata' => ['x' => str_repeat('y', 9000)]]);
    }

    public function testAmountsMustBeIntegers(): void
    {
        [$client] = Fixtures::client();
        foreach (['10000', 10000.0, true, null] as $bad) {
            try {
                $client->payments->create(['amount' => $bad, 'customer' => ['phone' => '+255712340000']]);
                self::fail('expected rejection of ' . var_export($bad, true));
            } catch (InvalidRequestException $e) {
                self::assertSame('amount', $e->param);
            }
        }
    }

    public function testPhoneNumbersAreValidated(): void
    {
        [$client] = Fixtures::client();
        foreach (['0712340000', '+25571234000', '+255 712 340 000', '+1255712340000', "+255712340000\n"] as $bad) {
            try {
                $client->payments->create(['amount' => 10000, 'customer' => ['phone' => $bad]]);
                self::fail('expected rejection of ' . $bad);
            } catch (InvalidRequestException $e) {
                self::assertSame('customer.phone', $e->param);
            }
        }
    }

    public function testEnumsAreValidated(): void
    {
        [$client] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        $client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712340000'], 'channel' => 'paypal']);
    }

    public function testWebhookUrlsMustBeHttps(): void
    {
        [$client] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        $client->webhookEndpoints->create(['url' => 'http://merchant.example/hook']);
    }

    public function testCursorIsOpaqueButBounded(): void
    {
        [$client] = Fixtures::client();
        $this->expectException(InvalidRequestException::class);
        $client->payments->list(['cursor' => str_repeat('c', 201)]);
    }

    public function testOversizedResponsesAreRefused(): void
    {
        [$client, $http] = Fixtures::client();
        $http->queue(new Response(200, ['Content-Type' => 'application/json'], str_repeat(' ', 16777217)));
        $this->expectException(ApiConnectionException::class);
        $client->balance->get();
    }

    public function testNonJsonErrorBodiesAreTruncated(): void
    {
        [$client, $http] = Fixtures::client(0);
        $http->queue(new Response(502, ['Content-Type' => 'text/html'], str_repeat('<b>', 5000)));
        try {
            $client->balance->get();
            self::fail('expected an exception');
        } catch (ApiException $e) {
            self::assertSame('unknown', $e->errorCode);
            self::assertIsString($e->details['raw'] ?? null);
            self::assertLessThanOrEqual(4096, \strlen($e->details['raw']));
        }
    }

    public function testExceptionsNeverContainTheApiKey(): void
    {
        [$client, $http] = Fixtures::client(0);
        $http->json(401, Fixtures::load('getBalance')['responses']['401']['body']);
        try {
            $client->balance->get();
            self::fail('expected an exception');
        } catch (ApiException $e) {
            self::assertStringNotContainsString(Fixtures::TEST_KEY, (string) $e);
            self::assertStringNotContainsString(Fixtures::TEST_KEY, json_encode($e->headers, JSON_THROW_ON_ERROR));
        }
    }

    public function testWebhookVerificationBoundsInputSizes(): void
    {
        $vector = Fixtures::load('webhook-vector');
        self::assertFalse(Webhook::verifySignature($vector['secret'], str_repeat('x', 1048577), $vector['header'], now: $vector['nowValid']));
        self::assertFalse(Webhook::verifySignature($vector['secret'], $vector['body'], str_repeat('t', 5000), now: $vector['nowValid']));
    }
}
