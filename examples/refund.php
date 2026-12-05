<?php

declare(strict_types=1);

// Refunds part of a succeeded payment and waits for the result.
// Usage: php examples/refund.php pay_... [amount]

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;
use PaySafe\Exception\InsufficientFundsException;
use PaySafe\Exception\InvalidStateException;
use PaySafe\Http\RequestOptions;

$paymentId = $argv[1] ?? null;
if ($paymentId === null) {
    fwrite(STDERR, "usage: php examples/refund.php <payment id> [amount]\n");
    exit(2);
}
$amount = isset($argv[2]) ? (int) $argv[2] : null;

$client = new Client();

try {
    $params = ['payment' => $paymentId, 'reason' => 'requested_by_customer'];
    if ($amount !== null) {
        $params['amount'] = $amount;
    }
    $refund = $client->refunds->create($params, RequestOptions::idempotencyKey('refund-' . $paymentId . '-1'));
    printf("Refund %s %s\n", $refund->id, $refund->status);
    $final = $client->refunds->waitForTerminal($refund->id);
    printf("Final: %s %s\n", $final->status, $final->failureReason ?? '');
} catch (InsufficientFundsException $e) {
    printf("Not enough available balance: have %d, need %d\n", $e->available() ?? 0, $e->requested() ?? 0);
} catch (InvalidStateException $e) {
    printf("Cannot refund: %s\n", $e->getMessage());
}
