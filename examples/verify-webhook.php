<?php

declare(strict_types=1);

// Minimal webhook receiver for PHP's built-in server. Verifies the signature before anything else.
// Run:  PAYSAFE_WEBHOOK_SECRET=paysafe_webhook_... php -S 0.0.0.0:8080 examples/verify-webhook.php
// Self-test without a secret: php examples/verify-webhook.php

require __DIR__ . '/../vendor/autoload.php';

use PaySafe\Exception\SignatureVerificationException;
use PaySafe\Webhook;

if (PHP_SAPI === 'cli') {
    $vector = json_decode((string) file_get_contents(__DIR__ . '/../tests/fixtures/webhook-vector.json'), true, 512, JSON_THROW_ON_ERROR);
    $event = Webhook::constructEvent($vector['secret'], $vector['body'], $vector['header'], now: $vector['nowValid']);
    printf("Self-test ok: %s %s\n", $event->type, $event->payment()?->id);
    exit(0);
}

$secret = getenv('PAYSAFE_WEBHOOK_SECRET');
if ($secret === false || $secret === '') {
    http_response_code(500);
    exit('PAYSAFE_WEBHOOK_SECRET is not set');
}

$rawBody = (string) file_get_contents('php://input');
$header = $_SERVER['HTTP_PAYSAFE_SIGNATURE'] ?? null;

try {
    $event = Webhook::constructEvent($secret, $rawBody, $header);
} catch (SignatureVerificationException $e) {
    http_response_code(400);
    exit('invalid signature: ' . $e->reason);
}

// Deduplicate on the event id (PaySafe retries and replays carry the same id), then act.
switch ($event->type) {
    case 'payment.succeeded':
        $payment = $event->payment();
        error_log(sprintf('paid %s %d', $payment?->id, $payment?->amount));
        break;
    case 'payment.failed':
    case 'payment.expired':
        error_log('not paid: ' . $event->type);
        break;
    default:
        error_log('ignored ' . $event->type);
}

http_response_code(200);
echo 'ok';
