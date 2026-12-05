<?php

declare(strict_types=1);

// Lists succeeded payments from the last 7 days, walking every page with the auto-paging iterator.

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;

$client = new Client();

$page = $client->payments->list([
    'status' => 'succeeded',
    'created_gte' => new DateTimeImmutable('-7 days'),
    'limit' => 50,
]);

$total = 0;
foreach ($page->autoPagingIterator() as $payment) {
    printf("%s %s TZS %d %s\n", $payment->createdAt, $payment->id, $payment->amount, $payment->reference ?? '');
    $total += $payment->amount;
}
printf("Total: TZS %s\n", number_format($total));
