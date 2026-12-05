<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Model\Balance as BalanceModel;
use PaySafe\Model\Page;
use PaySafe\Model\Transaction;

final class Balance extends AbstractResource
{
    public function get(): BalanceModel
    {
        $response = $this->transport->request('GET', $this->path('balance'));

        return BalanceModel::fromArray($response->body ?? [], $response);
    }

    /**
     * Ledger entries, newest first.
     *
     * @param array<string, mixed> $params limit, cursor
     *
     * @return Page<Transaction>
     */
    public function transactions(array $params = []): Page
    {
        $response = $this->transport->request('GET', $this->path('transactions'), $this->query($params));

        return Page::fromArray($response->body ?? [], Transaction::class, $response, fn (string $cursor): Page => $this->transactions(['cursor' => $cursor] + $params));
    }
}
