<?php

declare(strict_types=1);

namespace PaySafe\Tests\Unit;

use PaySafe\Exception\ApiException;
use PaySafe\Exception\AuthenticationException;
use PaySafe\Exception\ConflictException;
use PaySafe\Exception\ErrorMapper;
use PaySafe\Exception\FeatureDisabledException;
use PaySafe\Exception\IdempotencyConflictException;
use PaySafe\Exception\IdempotencyInProgressException;
use PaySafe\Exception\InsufficientFundsException;
use PaySafe\Exception\InternalException;
use PaySafe\Exception\InvalidStateException;
use PaySafe\Exception\NotFoundException;
use PaySafe\Exception\PermissionException;
use PaySafe\Exception\ProviderException;
use PaySafe\Exception\ProviderUnavailableException;
use PaySafe\Exception\RateLimitException;
use PaySafe\Exception\ServiceUnavailableException;
use PaySafe\Exception\ValidationException;
use PaySafe\Http\ApiResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ErrorMapperTest extends TestCase
{
    /**
     * @return iterable<string, array{int, string, class-string<ApiException>, bool}>
     */
    public static function codes(): iterable
    {
        yield 'validation' => [400, 'validation_error', ValidationException::class, false];
        yield 'authentication' => [401, 'authentication_error', AuthenticationException::class, false];
        yield 'permission' => [403, 'permission_error', PermissionException::class, false];
        yield 'feature' => [403, 'feature_disabled', FeatureDisabledException::class, false];
        yield 'not found' => [404, 'not_found', NotFoundException::class, false];
        yield 'funds' => [402, 'insufficient_funds', InsufficientFundsException::class, false];
        yield 'conflict' => [409, 'conflict', ConflictException::class, false];
        yield 'idem conflict' => [409, 'idempotency_conflict', IdempotencyConflictException::class, false];
        yield 'idem in progress' => [409, 'idempotency_in_progress', IdempotencyInProgressException::class, true];
        yield 'state' => [409, 'invalid_state', InvalidStateException::class, false];
        yield 'rate' => [429, 'rate_limited', RateLimitException::class, true];
        yield 'provider' => [502, 'provider_error', ProviderException::class, false];
        yield 'provider down' => [503, 'provider_unavailable', ProviderUnavailableException::class, true];
        yield 'service down' => [503, 'service_unavailable', ServiceUnavailableException::class, true];
        yield 'internal' => [500, 'internal_error', InternalException::class, true];
    }

    /**
     * @param class-string<ApiException> $class
     */
    #[DataProvider('codes')]
    public function testEveryDocumentedCodeMapsToItsException(int $status, string $code, string $class, bool $retryable): void
    {
        $response = new ApiResponse($status, ['x-request-id' => 'req_1', 'retry-after' => '3'], ['error' => ['code' => $code, 'message' => 'm', 'request_id' => 'req_1', 'param' => 'amount', 'details' => ['scope' => 'api:key'], 'doc_url' => 'https://paysafe.co.tz/docs/errors#' . $code]], '{}');
        $e = ErrorMapper::fromResponse($response);
        self::assertInstanceOf($class, $e);
        self::assertSame($status, $e->statusCode);
        self::assertSame($code, $e->errorCode);
        self::assertSame('req_1', $e->requestId);
        self::assertSame('amount', $e->param);
        self::assertSame(['scope' => 'api:key'], $e->details);
        self::assertSame(3, $e->retryAfter);
        self::assertSame($retryable, $e->isRetryable());
        self::assertStringContainsString($code, (string) $e);
    }

    public function testUnknownCodeFallsBackToStatus(): void
    {
        $e = ErrorMapper::fromResponse(new ApiResponse(404, [], ['error' => ['code' => 'brand_new_code', 'message' => 'x', 'request_id' => 'req_2']], '{}'));
        self::assertInstanceOf(NotFoundException::class, $e);
        self::assertSame('brand_new_code', $e->errorCode);

        $e = ErrorMapper::fromResponse(new ApiResponse(418, [], ['error' => ['code' => 'teapot', 'message' => 'x', 'request_id' => 'req_3']], '{}'));
        self::assertSame(ApiException::class, $e::class);
    }

    public function testRequestIdFallsBackToTheHeader(): void
    {
        $e = ErrorMapper::fromResponse(new ApiResponse(500, ['x-request-id' => 'req_h'], null, 'oops'));
        self::assertInstanceOf(InternalException::class, $e);
        self::assertSame('req_h', $e->requestId);
        self::assertSame('unknown', $e->errorCode);
    }

    public function testRetryAfterAcceptsHttpDates(): void
    {
        $response = new ApiResponse(429, ['retry-after' => gmdate('D, d M Y H:i:s \G\M\T', time() + 120)], null, '');
        self::assertEqualsWithDelta(120, $response->retryAfter(), 2);
    }

    public function testPermissionHelpers(): void
    {
        $e = ErrorMapper::fromResponse(new ApiResponse(403, [], ['error' => ['code' => 'permission_error', 'message' => 'x', 'request_id' => 'r', 'details' => ['code' => 'ip_not_allowed', 'ip' => '2a02::1']]], '{}'));
        self::assertInstanceOf(PermissionException::class, $e);
        self::assertTrue($e->isIpNotAllowed());
        self::assertSame('2a02::1', $e->observedIp());
    }
}
