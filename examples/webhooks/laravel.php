<?php

declare(strict_types=1);

// Laravel controller for PaySafe webhooks.
// routes/api.php:  Route::post('/paysafe/webhook', PaySafeWebhookController::class)
//                  ->withoutMiddleware([\App\Http\Middleware\VerifyCsrfToken::class]);
// config/services.php: 'paysafe' => ['webhook_secret' => env('PAYSAFE_WEBHOOK_SECRET')]

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use PaySafe\Exception\SignatureVerificationException;
use PaySafe\Webhook;

final class PaySafeWebhookController extends Controller
{
    public function __invoke(Request $request): Response
    {
        try {
            $event = Webhook::constructEvent(
                (string) config('services.paysafe.webhook_secret'),
                $request->getContent(),
                $request->header('PaySafe-Signature'),
            );
        } catch (SignatureVerificationException $e) {
            return response('invalid signature', 400);
        }

        if (!Cache::add('paysafe:event:' . $event->id, true, now()->addDay())) {
            return response('duplicate', 200);
        }

        match ($event->type) {
            'payment.succeeded' => $this->markOrderPaid($event->payment()?->reference, $event->payment()?->id),
            'payment.failed', 'payment.expired', 'payment.cancelled' => $this->markOrderUnpaid($event->payment()?->reference),
            default => null,
        };

        return response('ok', 200);
    }

    private function markOrderPaid(?string $reference, ?string $paymentId): void
    {
        // Load the order by $reference and record $paymentId.
    }

    private function markOrderUnpaid(?string $reference): void
    {
    }
}
