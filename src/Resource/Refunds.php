<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Http\RequestOptions;
use PaySafe\Model\Page;
use PaySafe\Model\Refund;
use PaySafe\Util\Validate;

final class Refunds extends AbstractResource
{
    public const REASONS = ['requested_by_customer', 'duplicate', 'fraudulent', 'other'];
    public const STATUSES = ['pending', 'processing', 'succeeded', 'failed', 'rejected'];

    /**
     * Refunds a succeeded payment (202 Accepted). Omit amount for a full refund of the remaining balance.
     *
     * @param array<string, mixed> $params payment, amount, reason, metadata
     */
    public function create(array $params, ?RequestOptions $options = null): Refund
    {
        Validate::required($params, ['payment']);
        Validate::id(\is_string($params['payment']) ? $params['payment'] : '', 'payment');
        Validate::optionalAmount($params, 'amount', 1, PHP_INT_MAX);
        Validate::enum($params, 'reason', self::REASONS);
        Validate::metadata($params);
        $response = $this->transport->request('POST', $this->path('refunds'), [], $params, Payments::withKey($options));

        return Refund::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params limit, cursor, payment, status
     *
     * @return Page<Refund>
     */
    public function list(array $params = []): Page
    {
        Validate::enum($params, 'status', self::STATUSES);
        if (isset($params['payment']) && \is_string($params['payment'])) {
            Validate::id($params['payment'], 'payment');
        }
        $response = $this->transport->request('GET', $this->path('refunds'), $this->query($params));

        return Page::fromArray($response->body ?? [], Refund::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): Refund
    {
        $response = $this->transport->request('GET', $this->path('refunds', Validate::id($id)));

        return Refund::fromArray($response->body ?? [], $response);
    }

    /**
     * @param (callable(Refund): void)|null $onUpdate
     * @param (callable(): bool)|null $shouldStop
     */
    public function waitForTerminal(string $id, int $intervalMs = 1000, int $timeoutMs = 60000, ?callable $onUpdate = null, ?callable $shouldStop = null): Refund
    {
        Validate::id($id);

        /** @var Refund */
        return $this->poll(fn (): Refund => $this->get($id), fn (Refund $r): bool => $r->isTerminal(), $intervalMs, $timeoutMs, $onUpdate, $shouldStop, 'refund ' . $id);
    }
}
