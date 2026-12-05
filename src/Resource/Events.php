<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Model\Event;
use PaySafe\Model\EventWithDeliveries;
use PaySafe\Model\Page;
use PaySafe\Util\Validate;

final class Events extends AbstractResource
{
    /**
     * @param array<string, mixed> $params limit, cursor, type, from, to, resourceId
     *
     * @return Page<Event>
     */
    public function list(array $params = []): Page
    {
        Validate::enum($params, 'type', WebhookEndpoints::EVENT_TYPES);
        foreach (['from', 'to'] as $field) {
            if (\array_key_exists($field, $params)) {
                $params[$field] = Validate::dateTime($params[$field], $field);
            }
        }
        if (isset($params['resourceId']) && \is_string($params['resourceId'])) {
            Validate::id($params['resourceId'], 'resourceId');
        }
        $response = $this->transport->request('GET', $this->path('events'), $this->query($params));

        return Page::fromArray($response->body ?? [], Event::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): EventWithDeliveries
    {
        $response = $this->transport->request('GET', $this->path('events', Validate::id($id)));

        return EventWithDeliveries::fromArray($response->body ?? [], $response);
    }
}
