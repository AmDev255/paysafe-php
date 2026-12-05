<?php

declare(strict_types=1);

// Symfony controller for PaySafe webhooks. Bind PAYSAFE_WEBHOOK_SECRET in services.yaml:
//   App\Controller\PaySafeWebhookController: { arguments: { $secret: '%env(PAYSAFE_WEBHOOK_SECRET)%' } }

namespace App\Controller;

use PaySafe\Exception\SignatureVerificationException;
use PaySafe\Webhook;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PaySafeWebhookController
{
    public function __construct(private readonly string $secret)
    {
    }

    #[Route('/paysafe/webhook', methods: ['POST'])]
    public function __invoke(Request $request): Response
    {
        try {
            $event = Webhook::constructEvent($this->secret, $request->getContent(), $request->headers->get('PaySafe-Signature'));
        } catch (SignatureVerificationException) {
            return new Response('invalid signature', 400);
        }

        // Persist $event->id first and skip if it already exists; deliveries can repeat.
        if ($event->type === 'payment.succeeded') {
            $payment = $event->payment();
            // Mark the order identified by $payment->reference as paid.
        }

        return new Response('ok', 200);
    }
}
