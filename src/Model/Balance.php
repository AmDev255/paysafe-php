<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Balance extends ApiResource
{
    public readonly bool $livemode;
    /** @var list<Money> */
    public readonly array $available;
    /** @var list<Money> */
    public readonly array $pending;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->livemode = $this->bool('livemode') ?? false;
        $this->available = self::moneyList($this->arr('available') ?? []);
        $this->pending = self::moneyList($this->arr('pending') ?? []);
    }

    public function availableAmount(string $currency = 'TZS'): int
    {
        return self::amountFor($this->available, $currency);
    }

    public function pendingAmount(string $currency = 'TZS'): int
    {
        return self::amountFor($this->pending, $currency);
    }

    /**
     * @param array<int|string, mixed> $items
     *
     * @return list<Money>
     */
    private static function moneyList(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (\is_array($item)) {
                $out[] = Money::fromArray($item);
            }
        }

        return $out;
    }

    /**
     * @param list<Money> $items
     */
    private static function amountFor(array $items, string $currency): int
    {
        foreach ($items as $money) {
            if ($money->currency === $currency) {
                return $money->amount;
            }
        }

        return 0;
    }
}
