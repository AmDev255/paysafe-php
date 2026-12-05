<?php

declare(strict_types=1);

namespace PaySafe\Http;

use PaySafe\Exception\ApiConnectionException;
use PaySafe\Exception\ApiException;
use PaySafe\Exception\ApiTimeoutException;
use PaySafe\Exception\ErrorMapper;
use PaySafe\Exception\ResponseTooLargeException;
use PaySafe\Util\Validate;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class Transport
{
    public const INITIAL_BACKOFF_MS = 500;
    public const MAX_BACKOFF_MS = 8000;
    public const IN_PROGRESS_SLEEP_MS = 1000;
    public const MAX_RESPONSE_BYTES = 16777216;

    /**
     * @param (callable(array<string, mixed>): void)|null $logger
     */
    public function __construct(
        private readonly string $apiKey,
        private readonly string $baseUrl,
        private readonly int $maxRetries,
        private readonly ?string $apiVersion,
        private readonly ClientInterface $http,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
        private readonly Sleeper $sleeper,
        private readonly string $userAgent,
        private $logger = null,
    ) {
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null, ?RequestOptions $options = null): ApiResponse
    {
        $options ??= new RequestOptions();
        $url = $this->baseUrl . $path . self::queryString($query);
        $json = $body === null ? null : self::encode($body);
        if ($json !== null) {
            Validate::bodySize($json);
        }
        $retryable = \in_array($method, ['GET', 'DELETE', 'PATCH'], true) || $options->idempotencyKey !== null;
        $maxAttempts = 1 + ($options->maxRetries ?? $this->maxRetries);
        $attempt = 0;

        while (true) {
            ++$attempt;
            $started = microtime(true);
            try {
                $response = $this->send($method, $url, $json, $options);
            } catch (ApiConnectionException $e) {
                $this->log($method, $path, null, $attempt, $started, $e->getMessage());
                if (!$retryable || $attempt >= $maxAttempts || $e instanceof ResponseTooLargeException) {
                    throw $e;
                }
                $this->sleeper->sleep($this->backoff($attempt));
                continue;
            }

            $this->log($method, $path, $response->statusCode, $attempt, $started, $response->requestId());
            if ($response->statusCode < 300) {
                return $response;
            }
            if ($response->statusCode < 400) {
                throw new ApiException($response->statusCode, 'unexpected_redirect', 'The API answered with a redirect, which this SDK never follows', $response->requestId(), null, null, null, $response->headers);
            }

            $error = ErrorMapper::fromResponse($response);
            $delay = $this->retryDelay($error, $retryable, $attempt);
            if ($delay === null || $attempt >= $maxAttempts) {
                throw $error;
            }
            $this->sleeper->sleep($delay);
        }
    }

    private function retryDelay(ApiException $error, bool $retryable, int $attempt): ?int
    {
        if ($error->errorCode === 'idempotency_in_progress') {
            return self::IN_PROGRESS_SLEEP_MS;
        }
        if ($error->statusCode === 429 || $error->statusCode === 503) {
            return $error->retryAfter !== null ? $error->retryAfter * 1000 : $this->backoff($attempt);
        }
        if ($error->statusCode >= 500 && $error->errorCode !== 'provider_error' && $retryable) {
            return $this->backoff($attempt);
        }

        return null;
    }

    private function backoff(int $attempt): int
    {
        $ceiling = min(self::MAX_BACKOFF_MS, self::INITIAL_BACKOFF_MS * (2 ** ($attempt - 1)));

        return random_int(0, (int) $ceiling);
    }

    private function send(string $method, string $url, ?string $json, RequestOptions $options): ApiResponse
    {
        $request = $this->requestFactory->createRequest($method, $url)
            ->withHeader('Authorization', 'Bearer ' . $this->apiKey)
            ->withHeader('Accept', 'application/json')
            ->withHeader('User-Agent', $this->userAgent);
        if ($this->apiVersion !== null) {
            $request = $request->withHeader('PaySafe-Version', $this->apiVersion);
        }
        if ($options->idempotencyKey !== null) {
            $request = $request->withHeader('Idempotency-Key', $options->idempotencyKey);
        }
        if ($options->requestId !== null) {
            $request = $request->withHeader('X-Request-ID', $options->requestId);
        }
        foreach ($options->headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($json !== null) {
            $request = $request->withHeader('Content-Type', 'application/json')->withBody($this->streamFactory->createStream($json));
        }

        try {
            $response = $this->http->sendRequest($request);
        } catch (NetworkExceptionInterface $e) {
            throw self::isTimeout($e) ? new ApiTimeoutException('Request to PaySafe timed out: ' . $e->getMessage(), 0, $e) : new ApiConnectionException('Could not reach PaySafe: ' . $e->getMessage(), 0, $e);
        } catch (ClientExceptionInterface $e) {
            throw new ApiConnectionException('HTTP client error: ' . $e->getMessage(), 0, $e);
        }

        return self::toApiResponse($response, $options->idempotencyKey);
    }

    private static function isTimeout(\Throwable $e): bool
    {
        if (method_exists($e, 'getHandlerContext')) {
            $context = $e->getHandlerContext();
            if (\is_array($context) && (($context['errno'] ?? null) === 28)) {
                return true;
            }
        }

        return preg_match('/timed? ?out/i', $e->getMessage()) === 1;
    }

    public static function toApiResponse(ResponseInterface $response, ?string $idempotencyKey = null): ApiResponse
    {
        $headers = [];
        foreach ($response->getHeaders() as $name => $values) {
            $headers[strtolower($name)] = implode(', ', $values);
        }
        $stream = $response->getBody();
        $raw = '';
        while (!$stream->eof() && \strlen($raw) <= self::MAX_RESPONSE_BYTES) {
            $chunk = $stream->read(65536);
            if ($chunk === '') {
                break;
            }
            $raw .= $chunk;
        }
        if (\strlen($raw) > self::MAX_RESPONSE_BYTES) {
            throw new ResponseTooLargeException('Response body exceeds the 16 MB limit');
        }
        $body = null;
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            $body = \is_array($decoded) ? $decoded : null;
        }

        return new ApiResponse($response->getStatusCode(), $headers, $body, $raw, $idempotencyKey);
    }

    /**
     * @param array<string, mixed> $query
     */
    public static function queryString(array $query): string
    {
        $parts = [];
        foreach ($query as $key => $value) {
            if ($value === null) {
                continue;
            }
            if (\is_bool($value)) {
                $value = $value ? 'true' : 'false';
            }
            $parts[] = rawurlencode((string) $key) . '=' . rawurlencode((string) $value);
        }

        return $parts === [] ? '' : '?' . implode('&', $parts);
    }

    /**
     * @param array<string, mixed> $body
     */
    public static function encode(array $body): string
    {
        return json_encode($body === [] ? new \stdClass() : $body, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    private function log(string $method, string $path, ?int $status, int $attempt, float $started, ?string $note): void
    {
        if ($this->logger === null) {
            return;
        }
        ($this->logger)([
            'method' => $method,
            'path' => $path,
            'status' => $status,
            'attempt' => $attempt,
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'request_id' => $status === null ? null : $note,
            'error' => $status === null ? $note : null,
        ]);
    }
}
