<?php

declare(strict_types=1);

namespace PaySafe;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Psr7\HttpFactory;
use PaySafe\Exception\ConfigurationException;
use PaySafe\Http\ApiResponse;
use PaySafe\Http\RequestOptions;
use PaySafe\Http\Sleeper;
use PaySafe\Http\SystemSleeper;
use PaySafe\Http\Transport;
use PaySafe\Resource\Balance;
use PaySafe\Resource\ControlNumbers;
use PaySafe\Resource\Customers;
use PaySafe\Resource\Events;
use PaySafe\Resource\PaymentLinks;
use PaySafe\Resource\Payments;
use PaySafe\Resource\Refunds;
use PaySafe\Resource\Topups;
use PaySafe\Resource\Transfers;
use PaySafe\Resource\WebhookEndpoints;
use PaySafe\Util\Validate;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

final class Client
{
    public const VERSION = '0.1.0';
    public const DEFAULT_BASE_URL = 'https://api.paysafe.co.tz';
    public const DEFAULT_TIMEOUT = 30.0;
    public const DEFAULT_MAX_RETRIES = 4;

    public readonly Environment $environment;
    public readonly Payments $payments;
    public readonly PaymentLinks $paymentLinks;
    public readonly ControlNumbers $controlNumbers;
    public readonly Refunds $refunds;
    public readonly Topups $topups;
    public readonly Balance $balance;
    public readonly Customers $customers;
    public readonly Transfers $transfers;
    public readonly WebhookEndpoints $webhookEndpoints;
    public readonly Events $events;

    private readonly Transport $transport;

    /**
     * @param string|null $apiKey secret key; defaults to the PAYSAFE_SECRET_KEY environment variable
     * @param string|null $baseUrl defaults to PAYSAFE_BASE_URL or https://api.paysafe.co.tz
     * @param float $timeout seconds per attempt, applied to the default HTTP client only
     * @param int $maxRetries retries after the first attempt (4 retries = 5 attempts)
     * @param string|null $apiVersion value for the PaySafe-Version header
     * @param (callable(array<string, mixed>): void)|null $logger receives one record per attempt
     */
    public function __construct(
        ?string $apiKey = null,
        ?string $baseUrl = null,
        float $timeout = self::DEFAULT_TIMEOUT,
        int $maxRetries = self::DEFAULT_MAX_RETRIES,
        ?string $apiVersion = null,
        ?ClientInterface $httpClient = null,
        ?RequestFactoryInterface $requestFactory = null,
        ?StreamFactoryInterface $streamFactory = null,
        ?Sleeper $sleeper = null,
        ?callable $logger = null,
        bool $allowInsecureHttp = false,
    ) {
        $apiKey ??= self::env('PAYSAFE_SECRET_KEY');
        if ($apiKey === null || $apiKey === '') {
            throw new ConfigurationException('No API key given and PAYSAFE_SECRET_KEY is not set');
        }
        if (preg_match('/^[A-Za-z0-9_]+$/D', $apiKey) !== 1) {
            throw new ConfigurationException('API key contains invalid characters');
        }
        $this->environment = Environment::fromApiKey($apiKey);

        $baseUrl ??= self::env('PAYSAFE_BASE_URL') ?? self::DEFAULT_BASE_URL;
        if (preg_match('/[\s\x00-\x1F\x7F]/', $baseUrl) === 1) {
            throw new ConfigurationException('baseUrl contains whitespace or control characters');
        }
        $baseUrl = rtrim($baseUrl, '/');
        if (str_ends_with($baseUrl, '/v1')) {
            $baseUrl = substr($baseUrl, 0, -3);
        }
        $parts = parse_url($baseUrl);
        if ($parts === false || !isset($parts['scheme'], $parts['host']) || isset($parts['user'], $parts['pass']) || isset($parts['query']) || isset($parts['fragment']) || preg_match('/[\s\x00-\x1F]/', $baseUrl) === 1) {
            throw new ConfigurationException('baseUrl must be an absolute URL without credentials, query or fragment');
        }
        $scheme = strtolower($parts['scheme']);
        if ($scheme !== 'https' && !($scheme === 'http' && ($allowInsecureHttp || Validate::isLoopback($parts['host'])))) {
            throw new ConfigurationException('baseUrl must use https (plain http is only allowed for localhost or with allowInsecureHttp)');
        }
        if ($timeout <= 0) {
            throw new ConfigurationException('timeout must be positive');
        }
        if ($maxRetries < 0) {
            throw new ConfigurationException('maxRetries must be zero or more');
        }

        $factory = new HttpFactory();
        $sleeper ??= new SystemSleeper();
        $this->transport = new Transport(
            $apiKey,
            $baseUrl,
            $maxRetries,
            $apiVersion,
            $httpClient ?? new GuzzleClient(['timeout' => $timeout, 'connect_timeout' => min(10.0, $timeout), 'http_errors' => false, 'allow_redirects' => false, 'verify' => true]),
            $requestFactory ?? $factory,
            $streamFactory ?? $factory,
            $sleeper,
            \sprintf('paysafe-php/%s (PHP %s)', self::VERSION, PHP_VERSION),
            $logger,
        );

        $this->payments = new Payments($this->transport, $sleeper);
        $this->paymentLinks = new PaymentLinks($this->transport, $sleeper);
        $this->controlNumbers = new ControlNumbers($this->transport, $sleeper);
        $this->refunds = new Refunds($this->transport, $sleeper);
        $this->topups = new Topups($this->transport, $sleeper);
        $this->balance = new Balance($this->transport, $sleeper);
        $this->customers = new Customers($this->transport, $sleeper);
        $this->transfers = new Transfers($this->transport, $sleeper);
        $this->webhookEndpoints = new WebhookEndpoints($this->transport, $sleeper);
        $this->events = new Events($this->transport, $sleeper);
    }

    /**
     * Low-level escape hatch: send any request under /v1 and get the decoded response.
     *
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null, ?RequestOptions $options = null): ApiResponse
    {
        return $this->transport->request(strtoupper($method), '/' . ltrim($path, '/'), $query, $body, $options);
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);
        if ($value === false || $value === '') {
            return null;
        }

        return $value;
    }
}
