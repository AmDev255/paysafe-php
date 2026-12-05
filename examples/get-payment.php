<?php

declare(strict_types=1);

// Retrieves a payment by id and waits for a terminal state.
// Usage: php examples/get-payment.php pay_01J7A9Q0K3M4N5P6R7S8T9V0W1

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;
use PaySafe\Exception\NotFoundException;

$id = $argv[1] ?? null;
if ($id === null) {
    fwrite(STDERR, "usage: php examples/get-payment.php <payment id>\n");
    exit(2);
}

$client = new Client();

try {
    $payment = $client->payments->get($id);
    printf("%s %s TZS %d for %s\n", $payment->id, $payment->status, $payment->amount, $payment->customer->phone);
    if (!$payment->isTerminal()) {
        $payment = $client->payments->waitForTerminal($payment->id);
        printf("Final status: %s\n", $payment->status);
    }
} catch (NotFoundException $e) {
    fwrite(STDERR, "No such payment in this project and environment\n");
    exit(1);
}
