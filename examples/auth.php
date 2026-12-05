<?php

declare(strict_types=1);

// Proves the key works with a read-only call and prints the rate-limit budget.
// Usage: PAYSAFE_SECRET_KEY=paysafe_test_... php examples/auth.php

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;
use PaySafe\Exception\ApiException;
use PaySafe\Exception\PaySafeException;

try {
    $client = new Client();
    $balance = $client->balance->get();
    $rate = $balance->lastResponse?->rateLimit();

    printf("Environment : %s\n", $client->environment->value);
    printf("Available   : TZS %s\n", number_format($balance->availableAmount()));
    printf("Pending     : TZS %s\n", number_format($balance->pendingAmount()));
    printf("Rate limit  : %s remaining of %s\n", $rate->remaining ?? '?', $rate->limit ?? '?');
    printf("Request id  : %s\n", $balance->requestId());
} catch (ApiException $e) {
    fwrite(STDERR, sprintf("API error %s (%d): %s [%s]\n", $e->errorCode, $e->statusCode, $e->getMessage(), $e->requestId));
    exit(1);
} catch (PaySafeException $e) {
    fwrite(STDERR, 'Error: ' . $e->getMessage() . "\n");
    exit(1);
}
