<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class ControlNumberWithEntries extends ControlNumber
{
    /** @var list<ControlNumberEntry> */
    public readonly array $entries;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $entries = [];
        foreach ($this->arr('entries') ?? [] as $entry) {
            if (\is_array($entry)) {
                $entries[] = new ControlNumberEntry($entry);
            }
        }
        $this->entries = $entries;
    }
}
