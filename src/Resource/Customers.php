<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Model\Customer;
use PaySafe\Model\Page;
use PaySafe\Util\Validate;

final class Customers extends AbstractResource
{
    /**
     * @param array<string, mixed> $params limit, cursor, search
     *
     * @return Page<Customer>
     */
    public function list(array $params = []): Page
    {
        Validate::string($params, 'search', 0, 120);
        $response = $this->transport->request('GET', $this->path('customers'), $this->query($params));

        return Page::fromArray($response->body ?? [], Customer::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): Customer
    {
        $response = $this->transport->request('GET', $this->path('customers', Validate::id($id)));

        return Customer::fromArray($response->body ?? [], $response);
    }
}
