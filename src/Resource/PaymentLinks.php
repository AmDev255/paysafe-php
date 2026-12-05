<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Model\Page;
use PaySafe\Model\PaymentLink;
use PaySafe\Util\Validate;

final class PaymentLinks extends AbstractResource
{
    public const STATUSES = ['active', 'paused', 'archived'];

    /**
     * @param array<string, mixed> $params title, description, amount, min_amount, max_amount, currency, collect_name, collect_email, max_payments, expires_at, success_message, redirect_url, logo, accent_color
     */
    public function create(array $params): PaymentLink
    {
        Validate::required($params, ['title']);
        self::validateCommon($params);
        Validate::string($params, 'title', 2, 120);
        foreach (['amount', 'min_amount', 'max_amount'] as $field) {
            Validate::optionalAmount($params, $field, Payments::MIN_AMOUNT, Payments::MAX_AMOUNT);
        }
        Validate::enum($params, 'currency', ['TZS']);
        $params = self::formatDates($params);
        $response = $this->transport->request('POST', $this->path('payment-links'), [], $params);

        return PaymentLink::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params limit, cursor, status
     *
     * @return Page<PaymentLink>
     */
    public function list(array $params = []): Page
    {
        Validate::enum($params, 'status', self::STATUSES);
        $response = $this->transport->request('GET', $this->path('payment-links'), $this->query($params));

        return Page::fromArray($response->body ?? [], PaymentLink::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): PaymentLink
    {
        $response = $this->transport->request('GET', $this->path('payment-links', Validate::id($id)));

        return PaymentLink::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params title, description, max_payments, expires_at, status, success_message, redirect_url, collect_name, collect_email, logo, accent_color
     */
    public function update(string $id, array $params): PaymentLink
    {
        self::validateCommon($params);
        Validate::string($params, 'title', 2, 120);
        Validate::enum($params, 'status', self::STATUSES);
        $params = self::formatDates($params);
        $response = $this->transport->request('PATCH', $this->path('payment-links', Validate::id($id)), [], $params);

        return PaymentLink::fromArray($response->body ?? [], $response);
    }

    public function pause(string $id): PaymentLink
    {
        return $this->update($id, ['status' => 'paused']);
    }

    public function resume(string $id): PaymentLink
    {
        return $this->update($id, ['status' => 'active']);
    }

    public function archive(string $id): PaymentLink
    {
        return $this->update($id, ['status' => 'archived']);
    }

    /**
     * @param array<string, mixed> $params
     */
    private static function validateCommon(array $params): void
    {
        Validate::string($params, 'description', 1, 1000);
        Validate::string($params, 'success_message', 1, 255);
        Validate::url($params, 'redirect_url', 500);
        Validate::string($params, 'logo', 0, 240);
        Validate::string($params, 'accent_color', 0, 32);
        if (\array_key_exists('max_payments', $params) && $params['max_payments'] !== null) {
            Validate::amount($params['max_payments'], 1, 1000000, 'max_payments');
        }
        foreach (['collect_name', 'collect_email'] as $flag) {
            if (\array_key_exists($flag, $params) && !\is_bool($params[$flag])) {
                throw new \PaySafe\Exception\InvalidRequestException(\sprintf('%s must be a boolean', $flag), $flag);
            }
        }
    }

    /**
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    private static function formatDates(array $params): array
    {
        if (\array_key_exists('expires_at', $params)) {
            $params['expires_at'] = Validate::dateTime($params['expires_at'], 'expires_at');
        }

        return $params;
    }
}
