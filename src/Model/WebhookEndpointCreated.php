<?php

declare(strict_types=1);

namespace PaySafe\Model;

/**
 * Returned by createWebhookEndpoint only; the secret is never shown again.
 */
final class WebhookEndpointCreated extends WebhookEndpoint
{
    public readonly string $secret;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->secret = $this->str('secret') ?? '';
    }
}
