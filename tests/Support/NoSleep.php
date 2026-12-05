<?php

declare(strict_types=1);

namespace PaySafe\Tests\Support;

use PaySafe\Http\Sleeper;

final class NoSleep implements Sleeper
{
    /** @var list<int> */
    public array $sleeps = [];

    public function sleep(int $milliseconds): void
    {
        $this->sleeps[] = $milliseconds;
    }

    public function total(): int
    {
        return array_sum($this->sleeps);
    }
}
