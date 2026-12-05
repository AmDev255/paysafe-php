<?php

declare(strict_types=1);

namespace PaySafe\Exception;

use PaySafe\Http\ApiResponse;

final class ErrorMapper
{
    private const BY_CODE = [
        'validation_error' => ValidationException::class,
        'authentication_error' => AuthenticationException::class,
        'permission_error' => PermissionException::class,
        'feature_disabled' => FeatureDisabledException::class,
        'not_found' => NotFoundException::class,
        'insufficient_funds' => InsufficientFundsException::class,
        'conflict' => ConflictException::class,
        'idempotency_conflict' => IdempotencyConflictException::class,
        'idempotency_in_progress' => IdempotencyInProgressException::class,
        'invalid_state' => InvalidStateException::class,
        'rate_limited' => RateLimitException::class,
        'provider_error' => ProviderException::class,
        'provider_unavailable' => ProviderUnavailableException::class,
        'service_unavailable' => ServiceUnavailableException::class,
    ];

    private const BY_STATUS = [
        400 => ValidationException::class,
        401 => AuthenticationException::class,
        402 => InsufficientFundsException::class,
        403 => PermissionException::class,
        404 => NotFoundException::class,
        409 => ConflictException::class,
        429 => RateLimitException::class,
        503 => ServiceUnavailableException::class,
    ];

    public static function fromResponse(ApiResponse $response): ApiException
    {
        $error = $response->body['error'] ?? null;
        $details = null;
        if (\is_array($error)) {
            $code = \is_string($error['code'] ?? null) ? $error['code'] : 'unknown';
            $message = \is_string($error['message'] ?? null) ? $error['message'] : 'Request failed';
            $requestId = \is_string($error['request_id'] ?? null) ? $error['request_id'] : $response->requestId();
            $param = \is_string($error['param'] ?? null) ? $error['param'] : null;
            $details = \is_array($error['details'] ?? null) ? $error['details'] : null;
            $docUrl = \is_string($error['doc_url'] ?? null) ? $error['doc_url'] : null;
        } else {
            $code = 'unknown';
            $message = \sprintf('HTTP %d from the PaySafe API', $response->statusCode);
            $requestId = $response->requestId();
            $param = null;
            $docUrl = null;
            if ($response->rawBody !== '') {
                $details = ['raw' => substr($response->rawBody, 0, 4096)];
            }
        }

        $class = self::BY_CODE[$code] ?? self::BY_STATUS[$response->statusCode] ?? ($response->statusCode >= 500 ? InternalException::class : ApiException::class);

        return new $class(
            $response->statusCode,
            $code,
            $message,
            $requestId,
            $param,
            $details,
            $docUrl,
            $response->headers,
            $response->retryAfter(),
            $response->rateLimit(),
        );
    }
}
