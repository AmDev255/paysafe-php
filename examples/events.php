<?php

declare(strict_types=1);

// Lists recent payment events and shows the delivery attempts for the newest one.

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;

$client = new Client();

$events = $client->events->list([
    'type' => 'payment.succeeded',
    'from' => new DateTimeImmutable('-1 day'),
    'limit' => 10,
]);

foreach ($events as $event) {
    printf("%s %s %s\n", $event->createdAt, $event->id, $event->payment()->id ?? '');
}

$first = $events->data[0] ?? null;
if ($first !== null) {
    $detail = $client->events->get($first->id);
    foreach ($detail->deliveries as $delivery) {
        printf("  attempt %d %s HTTP %s %sms\n", $delivery->attempt, $delivery->status, $delivery->responseStatus ?? '-', $delivery->latencyMs ?? '-');
    }
}
