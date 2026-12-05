<?php

declare(strict_types=1);

namespace PaySafe\Tests\Unit;

use PaySafe\Exception\PollingTimeoutException;
use PaySafe\Tests\Support\Fixtures;
use PHPUnit\Framework\TestCase;

final class PollingTest extends TestCase
{
    public function testWaitsUntilTerminalAndReportsUpdates(): void
    {
        [$client, $http, $sleeper] = Fixtures::client();
        $payment = Fixtures::load('getPayment')['responses']['200']['body'];
        foreach (['pending', 'processing', 'processing', 'succeeded'] as $status) {
            $http->json(200, ['status' => $status] + $payment);
        }
        $seen = [];
        $result = $client->payments->waitForTerminal('pay_01J7A9Q0K3M4N5P6R7S8T9V0W1', 2000, 120000, function ($p) use (&$seen): void {
            $seen[] = $p->status;
        });
        self::assertSame('succeeded', $result->status);
        self::assertTrue($result->isSuccessful());
        self::assertSame(['pending', 'processing', 'succeeded'], $seen);
        self::assertSame([2000, 2000, 2000], $sleeper->sleeps);
    }

    public function testTimesOutWithTheLastObject(): void
    {
        [$client, $http] = Fixtures::client();
        $payment = Fixtures::load('getPayment')['responses']['200']['body'];
        for ($i = 0; $i < 4; ++$i) {
            $http->json(200, ['status' => 'processing'] + $payment);
        }
        try {
            $client->payments->waitForTerminal('pay_01J7A9Q0K3M4N5P6R7S8T9V0W1', 2000, 6000);
            self::fail('expected timeout');
        } catch (PollingTimeoutException $e) {
            self::assertSame('processing', $e->lastSeen?->get('status'));
        }
        self::assertCount(4, $http->requests);
    }

    public function testCanBeCancelled(): void
    {
        [$client, $http] = Fixtures::client();
        $refund = Fixtures::load('getRefund')['responses']['200']['body'];
        $http->json(200, ['status' => 'pending'] + $refund);
        $this->expectException(PollingTimeoutException::class);
        $client->refunds->waitForTerminal('rfd_01J7A9Q0K3M4N5P6R7S8T9V0W1', 1000, 60000, null, fn (): bool => true);
    }

    public function testIntervalSlowsDownAfterThirtySeconds(): void
    {
        [$client, $http, $sleeper] = Fixtures::client();
        $transfer = Fixtures::load('getTransfer')['responses']['200']['body'];
        for ($i = 0; $i < 20; ++$i) {
            $http->json(200, ['status' => 'in_review'] + $transfer);
        }
        $http->json(200, ['status' => 'completed'] + $transfer);
        $client->transfers->waitForTerminal('trf_01J7A9Q0K3M4N5P6R7S8T9V0W1', 2000, 120000);
        self::assertSame(2000, $sleeper->sleeps[0]);
        self::assertSame(5000, end($sleeper->sleeps));
    }
}
