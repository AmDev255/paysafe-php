<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Transfer extends ApiResource
{
    public const TERMINAL_STATUSES = ['completed', 'rejected', 'reversed'];

    public readonly string $id;
    public readonly string $direction;
    public readonly int $amount;
    public readonly string $currency;
    public readonly ?string $note;
    public readonly string $status;
    public readonly TransferParty $from;
    public readonly TransferParty $to;
    public readonly bool $livemode;
    public readonly string $createdAt;
    public readonly ?string $completedAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->direction = $this->str('direction') ?? '';
        $this->amount = $this->int('amount') ?? 0;
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->note = $this->str('note');
        $this->status = $this->str('status') ?? '';
        $this->from = TransferParty::fromArray($this->arr('from') ?? []);
        $this->to = TransferParty::fromArray($this->arr('to') ?? []);
        $this->livemode = $this->bool('livemode') ?? false;
        $this->createdAt = $this->str('created_at') ?? '';
        $this->completedAt = $this->str('completed_at');
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, self::TERMINAL_STATUSES, true);
    }
}
