<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Exception\InvalidRequestException;
use PaySafe\Model\ControlNumber;
use PaySafe\Model\ControlNumberWithEntries;
use PaySafe\Model\Page;
use PaySafe\Util\Validate;

final class ControlNumbers extends AbstractResource
{
    public const STATUSES = ['active', 'paid', 'expired', 'cancelled'];
    public const STATES = ['unpaid', 'partial', 'paid', 'overdue'];
    public const MODES = ['full', 'instalment'];
    public const MAX_AMOUNT = 1000000000000;

    /**
     * @param array<string, mixed> $params payer_name, title, amount, payer_phone, payer_email, payer_reference, description, reference, payment_type, mode, currency, expires_at, notes, instalments, metadata, image
     */
    public function create(array $params): ControlNumber
    {
        Validate::required($params, ['payer_name', 'title', 'amount']);
        Validate::string($params, 'payer_name', 1, 120);
        Validate::string($params, 'payer_phone', 0, 20);
        Validate::string($params, 'payer_email', 0, 255);
        Validate::string($params, 'payer_reference', 0, 120);
        Validate::string($params, 'title', 1, 150);
        Validate::string($params, 'description', 0, 500);
        Validate::string($params, 'reference', 0, 120);
        Validate::string($params, 'payment_type', 0, 60);
        Validate::string($params, 'notes', 0, 1000);
        Validate::string($params, 'image', 0, 240);
        Validate::enum($params, 'mode', self::MODES);
        Validate::enum($params, 'currency', ['TZS']);
        Validate::amount($params['amount'], 1, self::MAX_AMOUNT);
        Validate::metadata($params);
        if (\array_key_exists('expires_at', $params)) {
            $params['expires_at'] = Validate::dateTime($params['expires_at'], 'expires_at');
        }
        if (\array_key_exists('instalments', $params) && $params['instalments'] !== null) {
            $params['instalments'] = self::validateInstalments($params['instalments']);
        }
        $response = $this->transport->request('POST', $this->path('control-numbers'), [], $params);

        return ControlNumber::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params limit, cursor, status, state, batch, customer, q
     *
     * @return Page<ControlNumber>
     */
    public function list(array $params = []): Page
    {
        Validate::enum($params, 'status', self::STATUSES);
        Validate::enum($params, 'state', self::STATES);
        Validate::string($params, 'q', 0, 80);
        $response = $this->transport->request('GET', $this->path('control-numbers'), $this->query($params));

        return Page::fromArray($response->body ?? [], ControlNumber::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): ControlNumberWithEntries
    {
        $response = $this->transport->request('GET', $this->path('control-numbers', Validate::id($id)));

        return ControlNumberWithEntries::fromArray($response->body ?? [], $response);
    }

    public function cancel(string $id, string $reason): ControlNumber
    {
        $params = ['reason' => $reason];
        Validate::string($params, 'reason', 3, 500);
        $response = $this->transport->request('POST', $this->path('control-numbers', Validate::id($id), 'cancel'), [], $params);

        return ControlNumber::fromArray($response->body ?? [], $response);
    }

    /**
     * @return list<array{amount: int, due_at: string}>
     */
    private static function validateInstalments(mixed $instalments): array
    {
        if (!\is_array($instalments) || $instalments === []) {
            throw new InvalidRequestException('instalments must be a non-empty list', 'instalments');
        }
        $out = [];
        foreach (array_values($instalments) as $i => $item) {
            if (!\is_array($item) || !\array_key_exists('amount', $item) || !\array_key_exists('due_at', $item)) {
                throw new InvalidRequestException(\sprintf('instalments[%d] needs amount and due_at', $i), 'instalments');
            }
            Validate::amount($item['amount'], 1, self::MAX_AMOUNT, \sprintf('instalments[%d].amount', $i));
            $due = Validate::dateTime($item['due_at'], \sprintf('instalments[%d].due_at', $i));
            if ($due === null) {
                throw new InvalidRequestException(\sprintf('instalments[%d].due_at is required', $i), 'instalments');
            }
            $out[] = ['amount' => $item['amount'], 'due_at' => $due];
        }

        return $out;
    }
}
