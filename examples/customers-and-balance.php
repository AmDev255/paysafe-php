<?php

declare(strict_types=1);

// Reads the balance, the latest ledger entries and the customers who paid most.

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;

$client = new Client();

$balance = $client->balance->get();
printf("Available TZS %s, pending TZS %s\n", number_format($balance->availableAmount()), number_format($balance->pendingAmount()));

foreach ($client->balance->transactions(['limit' => 5]) as $tx) {
    printf("%s %-6s %-9s %8d → %d\n", $tx->createdAt, $tx->direction, $tx->bucket, $tx->amount, $tx->balanceAfter);
}

foreach ($client->customers->list(['limit' => 5]) as $customer) {
    printf("%s %s paid %d times, TZS %d\n", $customer->id, $customer->phone, $customer->paymentCount ?? 0, $customer->totalPaid ?? 0);
}
