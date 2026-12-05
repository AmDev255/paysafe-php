<?php

declare(strict_types=1);

// Creates a TZS 10,000 payment with a persisted idempotency key, then polls until it is terminal.
// Usage: php examples/create-payment.php [+255712340000]
// Sandbox suffixes: 0000 succeeds, 1111 is declined, 4444 expires.

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;
use PaySafe\Exception\ApiException;
use PaySafe\Exception\PollingTimeoutException;
use PaySafe\Http\RequestOptions;
use PaySafe\Model\Payment;

$phone = $argv[1] ?? '+255712340000';
$orderId = 'order-' . bin2hex(random_bytes(4));

// Store the key with the order before sending, so a crash and restart reuses it instead of charging twice.
$keyFile = sys_get_temp_dir() . '/paysafe-' . $orderId . '.key';
$idempotencyKey = is_file($keyFile) ? (string) file_get_contents($keyFile) : $orderId . '-attempt-1';
file_put_contents($keyFile, $idempotencyKey);

$client = new Client();

try {
    $payment = $client->payments->create([
        'amount' => 10000,
        'currency' => 'TZS',
        'customer' => ['phone' => $phone, 'name' => 'Amina Juma'],
        'reference' => $orderId,
        'description' => 'Order ' . $orderId,
        'metadata' => ['order_id' => $orderId],
    ], RequestOptions::idempotencyKey($idempotencyKey));

    printf("Created %s status=%s (HTTP %d%s)\n", $payment->id, $payment->status, $payment->lastResponse->statusCode ?? 0, $payment->lastResponse?->idempotentReplayed() ? ', replayed' : '');

    $final = $client->payments->waitForTerminal($payment->id, 2000, 120000, function (Payment $p): void {
        printf("  %s\n", $p->status);
    });

    if ($final->isSuccessful()) {
        printf("Paid: amount %d fee %d net %d\n", $final->amount, $final->fee, $final->net);
    } else {
        printf("Not paid: %s %s\n", $final->status, $final->failure->code ?? '');
    }
} catch (PollingTimeoutException $e) {
    printf("Still %s after the timeout; rely on the webhook\n", $e->lastSeen?->get('status') ?? 'unknown');
} catch (ApiException $e) {
    fwrite(STDERR, sprintf("API error %s (%d): %s [%s]\n", $e->errorCode, $e->statusCode, $e->getMessage(), $e->requestId));
    exit(1);
} finally {
    @unlink($keyFile);
}
