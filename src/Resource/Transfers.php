<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Http\RequestOptions;
use PaySafe\Model\Page;
use PaySafe\Model\Transfer;
use PaySafe\Util\Validate;

final class Transfers extends AbstractResource
{
    /**
     * Sends money from this project's available balance to another PaySafe project (201).
     *
     * @param array<string, mixed> $params to (handle), amount, currency, note
     */
    public function create(array $params, ?RequestOptions $options = null): Transfer
    {
        Validate::required($params, ['to', 'amount']);
        Validate::string($params, 'to', 3, 31);
        Validate::amount($params['amount'], 1, PHP_INT_MAX);
        Validate::enum($params, 'currency', ['TZS']);
        Validate::string($params, 'note', 0, 140);
        $response = $this->transport->request('POST', $this->path('transfers'), [], $params, Payments::withKey($options));

        return Transfer::fromArray($response->body ?? [], $response);
    }

    /**
     * @param array<string, mixed> $params limit, cursor
     *
     * @return Page<Transfer>
     */
    public function list(array $params = []): Page
    {
        $response = $this->transport->request('GET', $this->path('transfers'), $this->query($params));

        return Page::fromArray($response->body ?? [], Transfer::class, $response, fn (string $cursor): Page => $this->list(['cursor' => $cursor] + $params));
    }

    public function get(string $id): Transfer
    {
        $response = $this->transport->request('GET', $this->path('transfers', Validate::id($id)));

        return Transfer::fromArray($response->body ?? [], $response);
    }

    /**
     * @param (callable(Transfer): void)|null $onUpdate
     * @param (callable(): bool)|null $shouldStop
     */
    public function waitForTerminal(string $id, int $intervalMs = 2000, int $timeoutMs = 120000, ?callable $onUpdate = null, ?callable $shouldStop = null): Transfer
    {
        Validate::id($id);

        /** @var Transfer */
        return $this->poll(fn (): Transfer => $this->get($id), fn (Transfer $t): bool => $t->isTerminal(), $intervalMs, $timeoutMs, $onUpdate, $shouldStop, 'transfer ' . $id);
    }
}
