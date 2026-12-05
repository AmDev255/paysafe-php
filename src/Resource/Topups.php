<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Exception\InvalidRequestException;
use PaySafe\Http\RequestOptions;
use PaySafe\Model\Page;
use PaySafe\Model\Topup;
use PaySafe\Util\Validate;

final class Topups extends AbstractResource
{
    public const MIN_AMOUNT = 1000;
    public const MAX_AMOUNT = 10000000;

    /**
     * Opens a top-up into your own balance (202 Accepted). An Idempotency-Key is generated when none is given.
     * `checkout` is null in the first response; call get() a moment later to read it.
     *
     * @param array<string, mixed> $params amount, phone, prompt, currency, reference, description, expires_in
     */
    public function create(array $params, ?RequestOptions $options = null): Topup
    {
        Validate::required($params, ['amount', 'phone']);
        Validate::amount($params['amount'], self::MIN_AMOUNT, self::MAX_AMOUNT);
        Validate::phone($params['phone'], 'phone');
        if (isset($params['prompt']) && !\is_bool($params['prompt'])) {
            throw new InvalidRequestException('prompt must be a boolean', 'prompt');
        }
        Validate::enum($params, 'currency', ['TZS']);
        Validate::string($params, 'reference', 1, 120);
        Validate::string($params, 'description', 1, 255);
        Validate::optionalAmount($params, 'expires_in', 60, 86400);
        $response = $this->transport->request('POST', $this->path('topups'), [], $params, Payments::withKey($options));

        return Topup::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params limit, cursor
     *
     * @return Page<Topup>
     */
    public function list(array $params = []): Page
    {
        $response = $this->transport->request('GET', $this->path('topups'), $this->query($params));

        return Page::fromArray($response->body ?? [], Topup::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    /**
     * The id is the id of the underlying payment (pay_...).
     */
    public function get(string $id): Topup
    {
        $response = $this->transport->request('GET', $this->path('topups', Validate::id($id)));

        return Topup::fromArray($response->body ?? [], $response);
    }
}
