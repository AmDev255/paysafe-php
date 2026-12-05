<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Exception\InvalidRequestException;
use PaySafe\Model\WebhookEndpoint;
use PaySafe\Model\WebhookEndpointCreated;
use PaySafe\Util\Validate;

final class WebhookEndpoints extends AbstractResource
{
    public const EVENT_TYPES = [
        'payment.pending', 'payment.processing', 'payment.requires_action', 'payment.succeeded', 'payment.failed', 'payment.expired', 'payment.cancelled',
        'refund.pending', 'refund.succeeded', 'refund.failed',
        'payout.processing', 'payout.paid', 'payout.failed',
        'transfer.sent', 'transfer.received', 'transfer.in_review', 'transfer.rejected', 'transfer.reversed',
        'control_number.partially_paid', 'control_number.paid', 'control_number.expired', 'control_number.cancelled',
    ];

    /**
     * Not paginated: a project has a small number of endpoints.
     *
     * @return list<WebhookEndpoint>
     */
    public function list(): array
    {
        $response = $this->transport->request('GET', $this->path('webhook-endpoints'));
        $out = [];
        foreach (\is_array($response->body['data'] ?? null) ? $response->body['data'] : [] as $item) {
            if (\is_array($item)) {
                $out[] = WebhookEndpoint::fromArray($item, $response);
            }
        }

        return $out;
    }

    /**
     * The signing secret is only returned here; store it immediately.
     *
     * @param array<string, mixed> $params url, description, events
     */
    public function create(array $params): WebhookEndpointCreated
    {
        Validate::required($params, ['url']);
        Validate::url($params, 'url', 500);
        Validate::string($params, 'description', 0, 255);
        self::validateEvents($params);
        $response = $this->transport->request('POST', $this->path('webhook-endpoints'), [], $params);

        return WebhookEndpointCreated::fromArray($response->body ?? [], $response);
    }

    public function get(string $id): WebhookEndpoint
    {
        $response = $this->transport->request('GET', $this->path('webhook-endpoints', Validate::id($id)));

        return WebhookEndpoint::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params url, description, events, status (ENABLED | DISABLED)
     */
    public function update(string $id, array $params): WebhookEndpoint
    {
        Validate::url($params, 'url', 500);
        Validate::string($params, 'description', 0, 255);
        Validate::enum($params, 'status', ['ENABLED', 'DISABLED']);
        self::validateEvents($params);
        $response = $this->transport->request('PATCH', $this->path('webhook-endpoints', Validate::id($id)), [], $params);

        return WebhookEndpoint::fromArray($response->body ?? [], $response);
    }

    public function delete(string $id): void
    {
        $this->transport->request('DELETE', $this->path('webhook-endpoints', Validate::id($id)));
    }

    /**
     * @param array<string, mixed> $params
     */
    private static function validateEvents(array $params): void
    {
        if (!\array_key_exists('events', $params) || $params['events'] === null) {
            return;
        }
        $events = $params['events'];
        if (!\is_array($events) || $events === []) {
            throw new InvalidRequestException('events must be a non-empty list of event types or ["*"]', 'events');
        }
        foreach ($events as $event) {
            if ($event !== '*' && !\in_array($event, self::EVENT_TYPES, true)) {
                throw new InvalidRequestException(\sprintf('Unknown event type %s', \is_scalar($event) ? (string) $event : \gettype($event)), 'events');
            }
        }
    }
}
