<?php

declare(strict_types=1);

// Issues a control number for an invoice, reads it back with its payment entries, then cancels it.

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Client;

$client = new Client();

$number = $client->controlNumbers->create([
    'payer_name' => 'Amina Juma',
    'payer_phone' => '+255712340000',
    'payer_reference' => 'STU-2024-0091',
    'title' => 'Term 2 school fees',
    'reference' => 'INV-2026-0042',
    'payment_type' => 'fees',
    'mode' => 'instalment',
    'amount' => 450000,
    'expires_at' => '2026-12-31',
    'instalments' => [
        ['amount' => 225000, 'due_at' => '2026-11-30T00:00:00Z'],
        ['amount' => 225000, 'due_at' => '2026-12-31T00:00:00Z'],
    ],
]);
printf("Control number %s (%s) pay at %s\n", $number->formatted, $number->id, $number->payUrl);

$detail = $client->controlNumbers->get($number->id);
printf("Balance TZS %d, %d entries, %s\n", $detail->balance, count($detail->entries), $detail->paymentStatus);
foreach ($detail->entries as $entry) {
    printf("  %s %s %d via %s\n", $entry->paidAt, $entry->status, $entry->amount, $entry->method);
}

foreach ($client->controlNumbers->list(['state' => 'unpaid', 'limit' => 5]) as $item) {
    printf("%s %s owes %d\n", $item->formatted, $item->payer->name, $item->balance);
}

$cancelled = $client->controlNumbers->cancel($number->id, 'Issued in error during SDK example');
printf("Cancelled: %s\n", $cancelled->status);
