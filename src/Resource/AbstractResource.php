<?php

declare(strict_types=1);

namespace PaySafe\Resource;

use PaySafe\Exception\PollingTimeoutException;
use PaySafe\Http\Sleeper;
use PaySafe\Http\Transport;
use PaySafe\Model\ApiResource;
use PaySafe\Util\Validate;

abstract class AbstractResource
{
    public const MIN_POLL_INTERVAL_MS = 500;
    private const SLOW_POLL_AFTER_MS = 30000;
    private const SLOW_POLL_INTERVAL_MS = 5000;

    public function __construct(protected readonly Transport $transport, protected readonly Sleeper $sleeper)
    {
    }

    protected function path(string ...$segments): string
    {
        $encoded = [];
        foreach ($segments as $segment) {
            $encoded[] = rawurlencode($segment);
        }

        return '/v1/' . implode('/', $encoded);
    }

    /**
     * Normalises list filters: validates names and values, formats dates, drops nulls.
     *
     * @param array<string, mixed> $params
     *
     * @return array<string, mixed>
     */
    protected function query(array $params): array
    {
        Validate::listParams($params);
        $out = [];
        foreach ($params as $key => $value) {
            if ($value === null) {
                continue;
            }
            $out[$key] = $value instanceof \DateTimeInterface ? $value->format(\DateTimeInterface::RFC3339) : $value;
        }

        return $out;
    }

    /**
     * @template T of ApiResource
     *
     * @param \Closure(): T $fetch
     * @param \Closure(T): bool $isTerminal
     * @param (callable(T): void)|null $onUpdate
     * @param (callable(): bool)|null $shouldStop
     *
     * @return T
     */
    protected function poll(\Closure $fetch, \Closure $isTerminal, int $intervalMs, int $timeoutMs, ?callable $onUpdate, ?callable $shouldStop, string $what): ApiResource
    {
        $intervalMs = max(self::MIN_POLL_INTERVAL_MS, $intervalMs);
        $waited = 0;
        $lastStatus = null;
        while (true) {
            $object = $fetch();
            $status = $object->get('status');
            if ($onUpdate !== null && $status !== $lastStatus) {
                $onUpdate($object);
                $lastStatus = $status;
            }
            if ($isTerminal($object)) {
                return $object;
            }
            if ($shouldStop !== null && $shouldStop()) {
                throw new PollingTimeoutException(\sprintf('Polling for %s was cancelled', $what), $object);
            }
            if ($waited >= $timeoutMs) {
                throw new PollingTimeoutException(\sprintf('%s did not reach a terminal state within %d ms', $what, $timeoutMs), $object);
            }
            $sleep = $waited >= self::SLOW_POLL_AFTER_MS ? max($intervalMs, self::SLOW_POLL_INTERVAL_MS) : $intervalMs;
            $sleep = min($sleep, $timeoutMs - $waited);
            $this->sleeper->sleep($sleep);
            $waited += $sleep;
        }
    }
}
