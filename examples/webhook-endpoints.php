<?php

declare(strict_types=1);

// Registers a webhook endpoint, stores its secret, disables it and deletes it again.
// Usage: php examples/webhook-endpoints.php https://your-server.example/paysafe/webhook

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;

$url = $argv[1] ?? null;
if ($url === null) {
    fwrite(STDERR, "usage: php examples/webhook-endpoints.php <https url>\n");
    exit(2);
}

$client = new Client();

$endpoint = $client->webhookEndpoints->create([
    'url' => $url,
    'description' => 'Order fulfilment',
    'events' => ['payment.succeeded', 'payment.failed', 'refund.succeeded'],
]);
// The secret is returned once. Put it in your secret store as PAYSAFE_WEBHOOK_SECRET.
printf("Endpoint %s created; secret starts with %s…\n", $endpoint->id, substr($endpoint->secret, 0, 20));

foreach ($client->webhookEndpoints->list() as $item) {
    printf("%s %s %s streak=%d\n", $item->id, $item->status, $item->url, $item->failureStreak);
}

$disabled = $client->webhookEndpoints->update($endpoint->id, ['status' => 'DISABLED']);
printf("Now %s\n", $disabled->status);

$client->webhookEndpoints->delete($endpoint->id);
echo "Deleted\n";
