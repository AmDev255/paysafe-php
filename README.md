# PaySafe PHP SDK

Official PHP library for the [PaySafe](https://paysafe.co.tz) payments API. Accept mobile-money payments in Tanzania, issue refunds, control numbers and payment links, move money between projects, and receive signed webhooks.

Part of the [PaySafe SDK directory](https://github.com/AmDev255/paysafe-sdks). API reference: https://paysafe.co.tz/docs.

## Features

- Every served PaySafe API operation (29 operations, 10 resources) with typed request and response models
- Sandbox and production selected automatically from the key prefix
- Safe retries that honour `Retry-After`, idempotency keys that survive retries, cursor pagination helpers
- Polling helpers that wait for a payment, refund or transfer to reach a terminal state
- Webhook signature verification with secret rotation support and constant-time comparison
- One structured exception per documented error code, every error carries the request id
- Configurable timeouts, base URL, logger and HTTP client

## Installation

```bash
composer require paysafe-tz/paysafe-php
```

## Requirements

PHP 8.1 or newer with the `curl` and `json` extensions. Any PSR-18 HTTP client can be injected; Guzzle 7 is installed by default.

## Authentication

Create a secret key in the dashboard under API keys. Test keys start with `paysafe_test_`, live keys with `paysafe_live_`. Keep keys on the server; never ship them in browsers or mobile apps. The SDK reads `PAYSAFE_SECRET_KEY` when no key is passed.

## Sandbox setup

Use a `paysafe_test_` key. The sandbox is the same API with a simulated provider; the last four digits of the customer phone choose the outcome (`0000` succeeds, `1111` is declined, `4444` expires, see the [Sandbox guide](https://paysafe.co.tz/docs/sandbox)).

## Production setup

Switch to a `paysafe_live_` key once your organisation is verified. Register a live webhook endpoint and add your server's address to the project's IP allowlist. Nothing else changes.

## Quickstart

```php
<?php

use PaySafe\Client;
use PaySafe\Http\RequestOptions;

$client = new Client(apiKey: getenv('PAYSAFE_SECRET_KEY')); // paysafe_test_… selects the sandbox

$payment = $client->payments->create([
    'amount' => 10000,                                   // TZS, integer
    'customer' => ['phone' => '+255712340000', 'name' => 'Amina Juma'],
    'reference' => 'order-8812',
], RequestOptions::idempotencyKey('order-8812-attempt-1')); // persist the key before calling

echo $payment->id, ' ', $payment->status, PHP_EOL;        // 202 Accepted: still pending

$final = $client->payments->waitForTerminal($payment->id);  // or wait for the webhook
if ($final->isSuccessful()) {
    echo 'Paid, net TZS ', $final->net, PHP_EOL;
}
```

## Supported API resources

| Resource | Operations |
|---|---|
| Payments | create, list, get, cancel, waitForTerminal |
| Payment links | create, list, get, update |
| Control numbers | create, list, get, cancel |
| Refunds | create, list, get, waitForTerminal |
| Top-ups | create, list, get |
| Balance | get, transactions |
| Customers | list, get |
| Transfers | create, list, get, waitForTerminal |
| Webhook endpoints | list, create, get, update, delete |
| Events | list, get |
| Webhooks | verifySignature, constructEvent |

Planned by PaySafe and not yet served (not included): `ping`, payouts (`createPayout`, `getPayout`), `rotateWebhookEndpointSecret`.

## Usage examples

Runnable programs live in [`examples/`](examples/): authentication, creating and polling a payment, listing with pagination, refunds, payment links, control numbers, transfers, webhook endpoints, events and webhook verification, plus framework handlers under `examples/webhooks/`.

Every resource follows the same shape: `create`, `list`, `get`, plus resource-specific actions. Lists return a `Page` with `data`, `hasMore`, `nextCursor` and an `autoPagingIterator()`.

```php
// Pagination
foreach ($client->payments->list(['status' => 'succeeded', 'limit' => 100])->autoPagingIterator() as $payment) {
    // every payment across all pages
}

// Top-ups: add money to your own balance (prompt false opens the order for token, QR or hosted-page payment)
$topup = $client->topups->create(['amount' => 500000, 'phone' => '+255712345000', 'prompt' => false, 'reference' => 'FLOAT-DEC-03']);
$topup = $client->topups->get($topup->id); // $topup->checkout->payToken, ->qr and ->url once the order is open

// Refunds
$refund = $client->refunds->create(['payment' => $payment->id, 'amount' => 5000, 'reason' => 'requested_by_customer']);

// Payment links and control numbers
$link = $client->paymentLinks->create(['title' => 'Workshop ticket', 'amount' => 25000]);
$number = $client->controlNumbers->create(['payer_name' => 'Amina Juma', 'title' => 'Term 2 fees', 'amount' => 450000]);

// Transfers, balance, customers, events
$transfer = $client->transfers->create(['to' => 'merchant_shop', 'amount' => 5000]);
$available = $client->balance->get()->availableAmount();
$customer = $client->customers->get('cus_…');
$event = $client->events->get('evt_…');

// Webhook endpoints (the secret is returned once)
$endpoint = $client->webhookEndpoints->create(['url' => 'https://example.com/paysafe', 'events' => ['payment.succeeded']]);
```

Per-request options: `new RequestOptions(idempotencyKey: …, requestId: …, maxRetries: …, headers: […])`. Every model keeps the raw API object (`toArray()`), the response (`lastResponse`) and the request id (`requestId()`). Fields this version does not model stay reachable through `get('field')`.

Retries: 429 and 503 wait for `Retry-After`; `idempotency_in_progress` waits one second; 5xx and network errors are retried only when the request is idempotent (GET, PATCH, DELETE, or a POST with an idempotency key). The SDK generates a UUID key for `payments.create`, `refunds.create` and `transfers.create` when you do not pass one and exposes it on `$model->lastResponse->idempotencyKey`; pass your own key derived from the order to survive process restarts.

Security: ids, filters, headers and amounts are validated before any request; path and query values are percent-encoded; the base URL must be https (plain http only for localhost); redirects are never followed; TLS verification cannot be disabled; response bodies are capped at 16 MB; the key never appears in exceptions or logs.

## Error handling

Every non-2xx response raises a subclass of `PaySafe\Exception\ApiException` chosen by the error code, with `statusCode`, `errorCode`, `requestId`, `param`, `details`, `docUrl`, `retryAfter` and `rateLimit`:

```php
use PaySafe\Exception\ApiConnectionException;
use PaySafe\Exception\ApiException;
use PaySafe\Exception\InvalidRequestException;
use PaySafe\Exception\InvalidStateException;
use PaySafe\Exception\RateLimitException;
use PaySafe\Exception\ValidationException;

try {
    $client->payments->cancel($id);
} catch (ValidationException $e) {        // 400: fix the request ($e->param names the field)
} catch (InvalidStateException $e) {      // 409: read the object and decide again
} catch (RateLimitException $e) {         // 429 after retries: back off $e->retryAfter seconds
} catch (ApiException $e) {               // anything else from the API
    error_log("$e");                      // code (status) message [request_id]
} catch (ApiConnectionException $e) {     // no response at all (DNS, TLS, timeout)
} catch (InvalidRequestException $e) {    // rejected locally before any request was sent
}
```

Classes: ValidationException, AuthenticationException, PermissionException (with `isIpNotAllowed()` and `observedIp()`), FeatureDisabledException, NotFoundException, InsufficientFundsException, ConflictException, IdempotencyConflictException, IdempotencyInProgressException, InvalidStateException, RateLimitException, ProviderException, ProviderUnavailableException, ServiceUnavailableException, InternalException, ApiConnectionException, ApiTimeoutException, ResponseTooLargeException, SignatureVerificationException, PollingTimeoutException, ConfigurationException, InvalidRequestException. Unknown codes map by HTTP status.

## Webhook integration

Verify the raw body before parsing it. `constructEvent` checks the `PaySafe-Signature` header (HMAC-SHA256 over `t.body`, 300 s tolerance, constant-time comparison, several `v1=` values during rotation) and returns a typed `Event`:

```php
use PaySafe\Exception\SignatureVerificationException;
use PaySafe\Webhook;

$rawBody = file_get_contents('php://input');
try {
    $event = Webhook::constructEvent(getenv('PAYSAFE_WEBHOOK_SECRET'), $rawBody, $_SERVER['HTTP_PAYSAFE_SIGNATURE'] ?? null);
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}
// Deduplicate on $event->id, then act on $event->type / $event->payment()
```

`Webhook::verifySignature(...)` returns a boolean instead of throwing; both accept an array of secrets. Framework handlers for Laravel and Symfony are in `examples/webhooks/`, and `examples/verify-webhook.php` runs under the PHP built-in server.

## Testing

```bash
composer install
composer check        # php-cs-fixer, phpstan (level 8), phpunit
```

Unit, contract, network, security and webhook suites run offline against the fixtures in `tests/fixtures/` that are shared by every PaySafe SDK. The integration suite runs only when `PAYSAFE_SECRET_KEY` holds a `paysafe_test_` key (and optionally `PAYSAFE_BASE_URL`); it refuses live keys and uses the sandbox phone suffixes documented at https://paysafe.co.tz/docs/sandbox.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Report security issues as described in [SECURITY.md](SECURITY.md).

## License

[MIT](LICENSE)
