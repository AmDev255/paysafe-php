<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Transaction extends ApiResource
{
    public readonly string $id;
    public readonly string $type;
    public readonly string $direction;
    public readonly string $bucket;
    public readonly int $amount;
    public readonly int $balanceAfter;
    public readonly string $currency;
    /** @var array<string, mixed>|null */
    public readonly ?array $source;
    public readonly ?string $description;
    public readonly string $createdAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->type = $this->str('type') ?? '';
        $this->direction = $this->str('direction') ?? '';
        $this->bucket = $this->str('bucket') ?? '';
        $this->amount = $this->int('amount') ?? 0;
        $this->balanceAfter = $this->int('balance_after') ?? 0;
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->source = $this->arr('source');
        $this->description = $this->str('description');
        $this->createdAt = $this->str('created_at') ?? '';
    }
}
