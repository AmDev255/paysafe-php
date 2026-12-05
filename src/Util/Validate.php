<?php

declare(strict_types=1);

namespace PaySafe\Util;

use PaySafe\Exception\InvalidRequestException;

final class Validate
{
    public const MAX_BODY_BYTES = 65536;
    public const MAX_METADATA_BYTES = 8192;

    private const PROTECTED_HEADERS = ['authorization', 'host', 'content-length', 'transfer-encoding', 'connection'];

    public static function idempotencyKey(string $key): void
    {
        $length = \strlen($key);
        if ($length < 1 || $length > 255 || preg_match('/^[\x20-\x7E]+$/D', $key) !== 1) {
            throw new InvalidRequestException('Idempotency-Key must be 1 to 255 printable ASCII characters');
        }
    }

    public static function requestId(string $id): void
    {
        if (preg_match('/^[A-Za-z0-9._-]{8,64}$/D', $id) !== 1) {
            throw new InvalidRequestException('X-Request-ID must be 8 to 64 characters of A-Z a-z 0-9 . _ -');
        }
    }

    /**
     * Identifiers are placed in URL paths, so anything outside the id alphabet is rejected.
     */
    public static function id(string $id, string $name = 'id'): string
    {
        if (preg_match('/^[A-Za-z0-9_-]{1,64}$/D', $id) !== 1) {
            throw new InvalidRequestException(\sprintf('%s must be 1 to 64 characters of A-Z a-z 0-9 _ -', $name), $name);
        }

        return $id;
    }

    /**
     * @param array<string, string> $headers
     */
    public static function headers(array $headers): void
    {
        foreach ($headers as $name => $value) {
            if (!\is_string($name) || preg_match('/^[A-Za-z0-9-]{1,100}$/D', $name) !== 1) {
                throw new InvalidRequestException('Header names may only contain letters, digits and dashes');
            }
            if (\in_array(strtolower($name), self::PROTECTED_HEADERS, true)) {
                throw new InvalidRequestException(\sprintf('The %s header cannot be overridden', $name));
            }
            if (!\is_string($value) || preg_match('/[\x00-\x08\x0A-\x1F\x7F]/', $value) === 1 || \strlen($value) > 4096) {
                throw new InvalidRequestException(\sprintf('Header %s has an invalid value', $name));
            }
        }
    }

    /**
     * @param array<string, mixed> $params
     * @param list<string> $required
     */
    public static function required(array $params, array $required): void
    {
        foreach ($required as $field) {
            $value = self::dig($params, $field);
            if ($value === null || $value === '') {
                throw new InvalidRequestException(\sprintf('%s is required', $field), $field);
            }
        }
    }

    public static function phone(mixed $phone, string $field = 'customer.phone'): void
    {
        if (!\is_string($phone) || preg_match('/^\+255\d{9}$/D', $phone) !== 1) {
            throw new InvalidRequestException(\sprintf('%s must be an E.164 Tanzanian number (+255 followed by nine digits)', $field), $field);
        }
    }

    public static function amount(mixed $amount, int $min, int $max, string $field = 'amount'): void
    {
        if (!\is_int($amount) || $amount < $min || $amount > $max) {
            throw new InvalidRequestException(\sprintf('%s must be an integer between %d and %d', $field, $min, $max), $field);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function optionalAmount(array $params, string $field, int $min, int $max): void
    {
        if (\array_key_exists($field, $params) && $params[$field] !== null) {
            self::amount($params[$field], $min, $max, $field);
        }
    }

    /**
     * @param array<string, mixed> $params
     * @param list<string> $allowed
     */
    public static function enum(array $params, string $field, array $allowed): void
    {
        if (!\array_key_exists($field, $params) || $params[$field] === null) {
            return;
        }
        if (!\is_string($params[$field]) || !\in_array($params[$field], $allowed, true)) {
            throw new InvalidRequestException(\sprintf('%s must be one of %s', $field, implode(', ', $allowed)), $field);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function string(array $params, string $field, int $min, int $max): void
    {
        if (!\array_key_exists($field, $params) || $params[$field] === null) {
            return;
        }
        $value = $params[$field];
        if (!\is_string($value) || !mb_check_encoding($value, 'UTF-8') || mb_strlen($value) < $min || mb_strlen($value) > $max || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $value) === 1) {
            throw new InvalidRequestException(\sprintf('%s must be a string of %d to %d characters', $field, $min, $max), $field);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function limit(array $params): void
    {
        if (!\array_key_exists('limit', $params) || $params['limit'] === null) {
            return;
        }
        $limit = $params['limit'];
        if (!\is_int($limit) || $limit < 1 || $limit > 100) {
            throw new InvalidRequestException('limit must be an integer between 1 and 100', 'limit');
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function cursor(array $params): void
    {
        if (!\array_key_exists('cursor', $params) || $params['cursor'] === null) {
            return;
        }
        $cursor = $params['cursor'];
        if (!\is_string($cursor) || $cursor === '' || \strlen($cursor) > 200 || preg_match('/^[\x21-\x7E]+$/D', $cursor) !== 1) {
            throw new InvalidRequestException('cursor must be an opaque value returned by a previous list call', 'cursor');
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function listParams(array $params): void
    {
        self::limit($params);
        self::cursor($params);
        foreach ($params as $key => $value) {
            if (!\is_string($key) || preg_match('/^[A-Za-z0-9_]{1,40}$/D', $key) !== 1) {
                throw new InvalidRequestException('Query parameter names must be alphanumeric');
            }
            if ($value instanceof \DateTimeInterface || $value === null || \is_bool($value) || \is_int($value)) {
                continue;
            }
            if (!\is_string($value) || \strlen($value) > 500 || preg_match('/[\x00-\x1F\x7F]/', $value) === 1) {
                throw new InvalidRequestException(\sprintf('%s has an invalid value', $key), $key);
            }
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function metadata(array $params, string $field = 'metadata'): void
    {
        if (!\array_key_exists($field, $params) || $params[$field] === null) {
            return;
        }
        $metadata = $params[$field];
        if (!\is_array($metadata) && !($metadata instanceof \stdClass)) {
            throw new InvalidRequestException(\sprintf('%s must be an object', $field), $field);
        }
        if (\is_array($metadata)) {
            foreach (array_keys($metadata) as $key) {
                if (!\is_string($key)) {
                    throw new InvalidRequestException(\sprintf('%s keys must be strings', $field), $field);
                }
            }
        }
        $encoded = json_encode($metadata, JSON_UNESCAPED_UNICODE);
        if ($encoded === false || \strlen($encoded) > self::MAX_METADATA_BYTES) {
            throw new InvalidRequestException(\sprintf('%s must encode to at most %d bytes of JSON', $field, self::MAX_METADATA_BYTES), $field);
        }
    }

    /**
     * @param array<string, mixed> $params
     */
    public static function url(array $params, string $field, int $maxLength = 500): void
    {
        if (!\array_key_exists($field, $params) || $params[$field] === null) {
            return;
        }
        $url = $params[$field];
        if (!\is_string($url) || \strlen($url) > $maxLength || preg_match('/[\s\x00-\x1F\x7F]/', $url) === 1) {
            throw new InvalidRequestException(\sprintf('%s must be a URL of at most %d characters', $field, $maxLength), $field);
        }
        $parts = parse_url($url);
        if ($parts === false || !isset($parts['scheme'], $parts['host'])) {
            throw new InvalidRequestException(\sprintf('%s must be an absolute URL', $field), $field);
        }
        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && !($scheme === 'http' && self::isLoopback($parts['host']))) {
            throw new InvalidRequestException(\sprintf('%s must use https', $field), $field);
        }
    }

    public static function isLoopback(string $host): bool
    {
        return \in_array(strtolower(trim($host, '[]')), ['localhost', '127.0.0.1', '::1', 'host.docker.internal'], true);
    }

    public static function bodySize(string $json): void
    {
        if (\strlen($json) > self::MAX_BODY_BYTES) {
            throw new InvalidRequestException(\sprintf('Request body exceeds the %d byte limit', self::MAX_BODY_BYTES));
        }
    }

    public static function dateTime(mixed $value, string $field): ?string
    {
        if ($value === null) {
            return null;
        }
        if ($value instanceof \DateTimeInterface) {
            return $value->format(\DateTimeInterface::RFC3339);
        }
        if (\is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2}:\d{2}(\.\d+)?(Z|[+-]\d{2}:\d{2}))?$/D', $value) === 1) {
            return $value;
        }

        throw new InvalidRequestException(\sprintf('%s must be an RFC 3339 timestamp, a YYYY-MM-DD date or a DateTimeInterface', $field), $field);
    }

    /**
     * @param array<string, mixed> $params
     */
    private static function dig(array $params, string $path): mixed
    {
        $current = $params;
        foreach (explode('.', $path) as $segment) {
            if (!\is_array($current) || !\array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}
