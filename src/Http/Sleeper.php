<?php

declare(strict_types=1);

namespace PaySafe\Http;

interface Sleeper
{
    public function sleep(int $milliseconds): void;
}
