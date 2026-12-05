<?php

declare(strict_types=1);

namespace PaySafe;

use PaySafe\Exception\SignatureVerificationException;
use PaySafe\Model\Event;

final class Webhook
{
    public const DEFAULT_TOLERANCE = 300;
    public const SIGNATURE_HEADER = 'PaySafe-Signature';
    public const MAX_HEADER_BYTES = 4096;
    public const MAX_PAYLOAD_BYTES = 1048576;

    /**
     * @param string|list<string> $secret one secret, or several during a rotation on your side
     */
    public static function verifySignature(string|array $secret, string $payload, ?string $header, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): bool
    {
        try {
            self::check($secret, $payload, $header, $tolerance, $now);
        } catch (SignatureVerificationException) {
            return false;
        }

        return true;
    }

    /**
     * @param string|list<string> $secret
     *
     * @throws SignatureVerificationException
     */
    public static function constructEvent(string|array $secret, string $payload, ?string $header, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): Event
    {
        self::check($secret, $payload, $header, $tolerance, $now);
        $decoded = json_decode($payload, true);
        if (!\is_array($decoded) || !isset($decoded['id'], $decoded['type'])) {
            throw new SignatureVerificationException(SignatureVerificationException::INVALID_PAYLOAD, 'Webhook payload is not an event object');
        }

        return Event::fromArray($decoded);
    }

    public static function sign(string $secret, string $payload, ?int $timestamp = null): string
    {
        $timestamp ??= time();

        return \sprintf('t=%d,v1=%s', $timestamp, hash_hmac('sha256', $timestamp . '.' . $payload, $secret));
    }

    /**
     * @param string|list<string> $secret
     *
     * @throws SignatureVerificationException
     */
    private static function check(string|array $secret, string $payload, ?string $header, int $tolerance, ?int $now): void
    {
        if ($header === null || trim($header) === '') {
            throw new SignatureVerificationException(SignatureVerificationException::MISSING_HEADER, 'PaySafe-Signature header is missing');
        }
        if (\strlen($header) > self::MAX_HEADER_BYTES || \strlen($payload) > self::MAX_PAYLOAD_BYTES) {
            throw new SignatureVerificationException(SignatureVerificationException::MALFORMED_HEADER, 'Webhook header or payload is too large');
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $header) as $part) {
            $pair = explode('=', trim($part), 2);
            if (\count($pair) !== 2) {
                continue;
            }
            [$key, $value] = $pair;
            if ($key === 't') {
                $timestamp = $value;
            } elseif ($key === 'v1') {
                $signatures[] = strtolower(trim($value));
            }
        }
        if ($timestamp === null || preg_match('/^\d+$/D', $timestamp) !== 1 || $signatures === []) {
            throw new SignatureVerificationException(SignatureVerificationException::MALFORMED_HEADER, 'PaySafe-Signature header is malformed');
        }
        $t = (int) $timestamp;
        if (abs(($now ?? time()) - $t) > $tolerance) {
            throw new SignatureVerificationException(SignatureVerificationException::TIMESTAMP_OUTSIDE_TOLERANCE, 'Webhook timestamp is outside the tolerance window');
        }
        $secrets = \is_string($secret) ? [$secret] : $secret;
        foreach ($secrets as $candidate) {
            $expected = hash_hmac('sha256', $t . '.' . $payload, $candidate);
            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    return;
                }
            }
        }

        throw new SignatureVerificationException(SignatureVerificationException::SIGNATURE_MISMATCH, 'Webhook signature does not match');
    }
}
