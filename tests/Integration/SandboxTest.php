<?php

declare(strict_types=1);

namespace PaySafe\Tests\Integration;

use PaySafe\Client;
use PaySafe\Environment;
use PaySafe\Exception\InvalidStateException;
use PaySafe\Exception\NotFoundException;
use PaySafe\Exception\ValidationException;
use PaySafe\Model\Payment;
use PHPUnit\Framework\TestCase;

/**
 * Runs against a real sandbox (PAYSAFE_SECRET_KEY, optional PAYSAFE_BASE_URL). Skipped otherwise.
 * Never uses a live key.
 */
final class SandboxTest extends TestCase
{
    private Client $client;

    protected function setUp(): void
    {
        $key = getenv('PAYSAFE_SECRET_KEY');
        if ($key === false || $key === '') {
            self::markTestSkipped('PAYSAFE_SECRET_KEY not set');
        }
        $this->client = new Client();
        if ($this->client->environment !== Environment::Test) {
            self::fail('Integration tests only run with a paysafe_test_ key');
        }
    }

    public function testBalanceAndTransactions(): void
    {
        $balance = $this->client->balance->get();
        self::assertFalse($balance->livemode);
        self::assertNotNull($balance->requestId());
        $page = $this->client->balance->transactions(['limit' => 5]);
        self::assertLessThanOrEqual(5, \count($page));
    }

    public function testPaymentLifecycleWithSandboxSuffixes(): void
    {
        $payment = $this->client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712340000'], 'reference' => 'sdk-php-' . bin2hex(random_bytes(4))]);
        self::assertInstanceOf(Payment::class, $payment);
        self::assertSame(202, $payment->lastResponse?->statusCode);
        $final = $this->client->payments->waitForTerminal($payment->id, 2000, 60000);
        self::assertSame('succeeded', $final->status);

        $declined = $this->client->payments->create(['amount' => 10000, 'customer' => ['phone' => '+255712341111']]);
        $final = $this->client->payments->waitForTerminal($declined->id, 2000, 60000);
        self::assertSame('failed', $final->status);
        self::assertSame('customer_declined', $final->failure?->code);

        $listed = $this->client->payments->list(['limit' => 3]);
        self::assertGreaterThan(0, \count($listed));
        $fetched = $this->client->payments->get($payment->id);
        self::assertSame($payment->id, $fetched->id);

        $this->expectException(InvalidStateException::class);
        $this->client->payments->cancel($payment->id);
    }

    public function testValidationAndNotFoundErrors(): void
    {
        try {
            $this->client->request('POST', '/v1/payments', [], ['amount' => 5], \PaySafe\Http\RequestOptions::idempotencyKey('sdk-php-bad-' . bin2hex(random_bytes(4))));
            self::fail('expected validation error');
        } catch (ValidationException $e) {
            self::assertNotNull($e->requestId);
        }
        $this->expectException(NotFoundException::class);
        $this->client->payments->get('pay_00000000000000000000000000');
    }

    public function testWebhookEndpointsRoundTrip(): void
    {
        $created = $this->client->webhookEndpoints->create(['url' => 'https://example.com/paysafe/' . bin2hex(random_bytes(4)), 'events' => ['payment.succeeded']]);
        self::assertStringStartsWith('paysafe_webhook_', $created->secret);
        $updated = $this->client->webhookEndpoints->update($created->id, ['status' => 'DISABLED']);
        self::assertSame('DISABLED', $updated->status);
        self::assertContains($created->id, array_map(fn ($e) => $e->id, $this->client->webhookEndpoints->list()));
        $this->client->webhookEndpoints->delete($created->id);
        $this->expectException(NotFoundException::class);
        $this->client->webhookEndpoints->get($created->id);
    }

    public function testEventsAndCustomers(): void
    {
        $events = $this->client->events->list(['limit' => 2]);
        foreach ($events as $event) {
            $full = $this->client->events->get($event->id);
            self::assertSame($event->id, $full->id);
        }
        $customers = $this->client->customers->list(['limit' => 2]);
        foreach ($customers as $customer) {
            self::assertSame($customer->id, $this->client->customers->get($customer->id)->id);
        }
    }
}
