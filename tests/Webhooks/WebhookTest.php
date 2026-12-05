<?php

declare(strict_types=1);

namespace PaySafe\Tests\Webhooks;

use PaySafe\Exception\SignatureVerificationException;
use PaySafe\Model\Event;
use PaySafe\Tests\Support\Fixtures;
use PaySafe\Webhook;
use PHPUnit\Framework\TestCase;

final class WebhookTest extends TestCase
{
    /** @var array<string, mixed> */
    private array $v;

    protected function setUp(): void
    {
        $this->v = Fixtures::load('webhook-vector');
    }

    public function testValidSignatureVerifies(): void
    {
        self::assertTrue(Webhook::verifySignature($this->v['secret'], $this->v['body'], $this->v['header'], now: $this->v['nowValid']));
    }

    public function testLegacyDocsVectorVerifiesWithItsOwnSecret(): void
    {
        $header = 't=' . $this->v['timestamp'] . ',v1=' . $this->v['legacy']['signature'];
        self::assertTrue(Webhook::verifySignature($this->v['legacy']['secret'], $this->v['body'], $header, now: $this->v['nowValid']));
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], $header, now: $this->v['nowValid']));
    }

    public function testWrongSecretFails(): void
    {
        self::assertFalse(Webhook::verifySignature('paysafe_webhook_test_wrong', $this->v['body'], $this->v['header'], now: $this->v['nowValid']));
    }

    public function testModifiedBodyFails(): void
    {
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['tamperedBody'], $this->v['header'], now: $this->v['nowValid']));
    }

    public function testMissingOrMalformedHeaderFails(): void
    {
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], null, now: $this->v['nowValid']));
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], '', now: $this->v['nowValid']));
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], 'v1=' . $this->v['signature'], now: $this->v['nowValid']));
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], 't=abc,v1=' . $this->v['signature'], now: $this->v['nowValid']));
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], 't=' . $this->v['timestamp'], now: $this->v['nowValid']));
    }

    public function testTimestampOutsideToleranceFailsInBothDirections(): void
    {
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], $this->v['header'], now: $this->v['nowExpired']));
        self::assertFalse(Webhook::verifySignature($this->v['secret'], $this->v['body'], $this->v['header'], now: $this->v['nowFuture']));
        self::assertTrue(Webhook::verifySignature($this->v['secret'], $this->v['body'], $this->v['header'], tolerance: 1000, now: $this->v['nowExpired']));
    }

    public function testRotationHeaderWithTwoSignaturesAcceptsTheValidOne(): void
    {
        self::assertTrue(Webhook::verifySignature($this->v['secret'], $this->v['body'], $this->v['rotation']['header'], now: $this->v['nowValid']));
    }

    public function testArrayOfSecretsAcceptsAnyMatch(): void
    {
        $header = 't=' . $this->v['timestamp'] . ',v1=' . $this->v['secondSecret']['signature'];
        self::assertTrue(Webhook::verifySignature([$this->v['secret'], $this->v['secondSecret']['secret']], $this->v['body'], $header, now: $this->v['nowValid']));
        self::assertFalse(Webhook::verifySignature([$this->v['secret']], $this->v['body'], $header, now: $this->v['nowValid']));
    }

    public function testConstructEventReturnsATypedEvent(): void
    {
        $event = Webhook::constructEvent($this->v['secret'], $this->v['body'], $this->v['header'], now: $this->v['nowValid']);
        self::assertInstanceOf(Event::class, $event);
        self::assertSame('evt_01J7A9R5VKM4N5P6R7S8T9V0B6', $event->id);
        self::assertSame('payment.succeeded', $event->type);
        self::assertFalse($event->livemode);
        self::assertSame('pay_01J7A9Q0K3M4N5P6R7S8T9V0W1', $event->dataObject()['id']);
        self::assertSame('succeeded', $event->payment()?->status);
        self::assertNull($event->refund());
    }

    public function testConstructEventThrowsWithAReasonAndWithoutTheSecret(): void
    {
        try {
            Webhook::constructEvent($this->v['secret'], $this->v['tamperedBody'], $this->v['header'], now: $this->v['nowValid']);
            self::fail('expected an exception');
        } catch (SignatureVerificationException $e) {
            self::assertSame(SignatureVerificationException::SIGNATURE_MISMATCH, $e->reason);
            self::assertStringNotContainsString($this->v['secret'], $e->getMessage());
            self::assertStringNotContainsString($this->v['signature'], $e->getMessage());
        }
        try {
            Webhook::constructEvent($this->v['secret'], $this->v['body'], $this->v['header'], now: $this->v['nowExpired']);
            self::fail('expected an exception');
        } catch (SignatureVerificationException $e) {
            self::assertSame(SignatureVerificationException::TIMESTAMP_OUTSIDE_TOLERANCE, $e->reason);
        }
    }

    public function testConstructEventRejectsNonEventPayloads(): void
    {
        $body = '[1,2,3]';
        $header = Webhook::sign($this->v['secret'], $body, $this->v['timestamp']);
        $this->expectException(SignatureVerificationException::class);
        Webhook::constructEvent($this->v['secret'], $body, $header, now: $this->v['nowValid']);
    }

    public function testSignProducesAHeaderThatVerifies(): void
    {
        $header = Webhook::sign($this->v['secret'], $this->v['body'], $this->v['timestamp']);
        self::assertSame($this->v['header'], $header);
    }
}
