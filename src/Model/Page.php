<?php

declare(strict_types=1);

namespace PaySafe\Model;

use PaySafe\Http\ApiResponse;

/**
 * One page of a cursor-paginated list.
 *
 * @template T of ApiResource
 * @implements \IteratorAggregate<int, T>
 */
final class Page implements \IteratorAggregate, \Countable, \JsonSerializable
{
    /**
     * @param list<T> $data
     * @param (\Closure(string): Page<T>)|null $next fetches the page after this one
     */
    public function __construct(
        public readonly array $data,
        public readonly bool $hasMore,
        public readonly ?string $nextCursor,
        public readonly ?ApiResponse $lastResponse = null,
        private readonly ?\Closure $next = null,
    ) {
    }

    /**
     * @template U of ApiResource
     *
     * @param array<string, mixed> $body
     * @param class-string<U> $class
     * @param (\Closure(string): Page<U>)|null $next
     *
     * @return Page<U>
     */
    public static function fromArray(array $body, string $class, ?ApiResponse $response = null, ?\Closure $next = null): self
    {
        $items = [];
        foreach (\is_array($body['data'] ?? null) ? $body['data'] : [] as $item) {
            if (\is_array($item)) {
                $items[] = $class::fromArray($item, $response);
            }
        }
        $cursor = $body['next_cursor'] ?? null;

        return new self($items, (bool) ($body['has_more'] ?? false), \is_string($cursor) ? $cursor : null, $response, $next);
    }

    /**
     * @return \ArrayIterator<int, T>
     */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->data);
    }

    public function count(): int
    {
        return \count($this->data);
    }

    /**
     * @return Page<T>|null
     */
    public function nextPage(): ?self
    {
        if (!$this->hasMore || $this->nextCursor === null || $this->next === null) {
            return null;
        }

        return ($this->next)($this->nextCursor);
    }

    /**
     * Iterates over every item on this page and all following pages.
     *
     * @return \Generator<int, T>
     */
    public function autoPagingIterator(): \Generator
    {
        $page = $this;
        while ($page !== null) {
            foreach ($page->data as $item) {
                yield $item;
            }
            $page = $page->nextPage();
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['object' => 'list', 'data' => $this->data, 'has_more' => $this->hasMore, 'next_cursor' => $this->nextCursor];
    }
}
