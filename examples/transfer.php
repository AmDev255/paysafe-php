<?php

declare(strict_types=1);

// Sends TZS 5,000 to another PaySafe project by handle and lists recent transfers.
// Usage: php examples/transfer.php <recipient handle>

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;
use PaySafe\Exception\InsufficientFundsException;
use PaySafe\Http\RequestOptions;

$to = $argv[1] ?? null;
if ($to === null) {
    fwrite(STDERR, "usage: php examples/transfer.php <recipient handle>\n");
    exit(2);
}

$client = new Client();

try {
    $transfer = $client->transfers->create(
        ['to' => $to, 'amount' => 5000, 'note' => 'Shared delivery cost'],
        RequestOptions::idempotencyKey('transfer-' . $to . '-' . date('Ymd')),
    );
    printf("Transfer %s %s to %s (%s)\n", $transfer->id, $transfer->status, $transfer->to->name, $transfer->to->organization);
    if (!$transfer->isTerminal()) {
        $transfer = $client->transfers->waitForTerminal($transfer->id);
        printf("Review finished: %s\n", $transfer->status);
    }
} catch (InsufficientFundsException $e) {
    printf("Not enough available balance (have %d)\n", $e->available() ?? 0);
}

foreach ($client->transfers->list(['limit' => 5]) as $item) {
    printf("%s %s %d %s\n", $item->createdAt, $item->direction, $item->amount, $item->status);
}
