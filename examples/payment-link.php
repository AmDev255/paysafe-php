<?php

declare(strict_types=1);

// Creates a hosted payment link, lists links, then pauses and archives the new one.

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;

$client = new Client();

$link = $client->paymentLinks->create([
    'title' => 'Workshop ticket',
    'description' => 'One seat, Saturday session',
    'amount' => 25000,
    'collect_name' => true,
    'collect_email' => true,
    'max_payments' => 50,
    'expires_at' => new DateTimeImmutable('+14 days'),
]);
printf("Share this: %s (%s)\n", $link->url, $link->id);

foreach ($client->paymentLinks->list(['status' => 'active', 'limit' => 10]) as $item) {
    printf("%s %s paid %d/%s\n", $item->id, $item->title, $item->paidCount, $item->maxPayments ?? '∞');
}

$paused = $client->paymentLinks->pause($link->id);
printf("Paused: %s state=%s\n", $paused->status, $paused->state);

$archived = $client->paymentLinks->archive($link->id);
printf("Archived: %s\n", $archived->status);
