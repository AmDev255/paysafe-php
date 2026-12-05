<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Http\RequestOptions;
use PaySafe\Model\Page;
use PaySafe\Model\Payment;
use PaySafe\Util\Uuid;
use PaySafe\Util\Validate;

final class Payments extends AbstractResource
{
    public const CHANNELS = ['mpesa', 'tigopesa', 'airtel', 'halopesa'];
    public const STATUSES = ['created', 'pending', 'processing', 'requires_action', 'succeeded', 'failed', 'cancelled', 'expired', 'partially_refunded', 'refunded'];
    public const MIN_AMOUNT = 1000;
    public const MAX_AMOUNT = 10000000;

    /**
     * Starts a mobile-money charge (202 Accepted). Generates an Idempotency-Key when none is given;
     * read it back from $payment->lastResponse->idempotencyKey and persist it before retrying yourself.
     *
     * @param array<string, mixed> $params amount, customer{phone, name, email}, currency, reference, description, metadata, expires_in, channel
     */
    public function create(array $params, ?RequestOptions $options = null): Payment
    {
        Validate::required($params, ['amount', 'customer.phone']);
        Validate::amount($params['amount'], self::MIN_AMOUNT, self::MAX_AMOUNT);
        $customer = \is_array($params['customer']) ? $params['customer'] : [];
        Validate::phone($customer['phone'] ?? null);
        Validate::string($customer, 'name', 1, 100);
        Validate::string($customer, 'email', 3, 255);
        Validate::enum($params, 'currency', ['TZS']);
        Validate::enum($params, 'channel', self::CHANNELS);
        Validate::string($params, 'reference', 1, 120);
        Validate::string($params, 'description', 1, 255);
        Validate::metadata($params);
        if (\array_key_exists('expires_in', $params) && $params['expires_in'] !== null) {
            Validate::amount($params['expires_in'], 60, 900, 'expires_in');
        }
        $options = self::withKey($options);
        $response = $this->transport->request('POST', $this->path('payments'), [], $params, $options);

        return Payment::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params limit, cursor, status, reference, customer_phone, created_gte, created_lte
     *
     * @return Page<Payment>
     */
    public function list(array $params = []): Page
    {
        Validate::enum($params, 'status', self::STATUSES);
        $query = $this->query($params);
        $response = $this->transport->request('GET', $this->path('payments'), $query);

        return Page::fromArray($response->body ?? [], Payment::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): Payment
    {
        $response = $this->transport->request('GET', $this->path('payments', Validate::id($id)));

        return Payment::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params reason
     */
    public function cancel(string $id, array $params = [], ?RequestOptions $options = null): Payment
    {
        Validate::string($params, 'reason', 0, 255);
        $response = $this->transport->request('POST', $this->path('payments', Validate::id($id), 'cancel'), [], $params, self::withKey($options));

        return Payment::fromArray($response->body ?? [], $response);
    }

    /**
     * Polls GET /v1/payments/{id} until the payment is terminal.
     *
     * @param (callable(Payment): void)|null $onUpdate called on every status change
     * @param (callable(): bool)|null $shouldStop return true to stop early
     */
    public function waitForTerminal(string $id, int $intervalMs = 2000, int $timeoutMs = 120000, ?callable $onUpdate = null, ?callable $shouldStop = null): Payment
    {
        Validate::id($id);

        /** @var Payment */
        return $this->poll(fn (): Payment => $this->get($id), fn (Payment $p): bool => $p->isTerminal(), $intervalMs, $timeoutMs, $onUpdate, $shouldStop, 'payment ' . $id);
    }

    public static function withKey(?RequestOptions $options): RequestOptions
    {
        if ($options === null) {
            return RequestOptions::idempotencyKey(Uuid::v4());
        }

        return $options->idempotencyKey === null ? $options->withIdempotencyKey(Uuid::v4()) : $options;
    }
}
