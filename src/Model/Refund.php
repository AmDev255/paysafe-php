<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Refund extends ApiResource
{
    public const TERMINAL_STATUSES = ['succeeded', 'failed', 'rejected'];

    public readonly string $id;
    public readonly string $payment;
    public readonly int $amount;
    public readonly string $currency;
    public readonly string $status;
    public readonly ?string $reason;
    public readonly ?string $failureReason;
    /** @var array<string, mixed> */
    public readonly array $metadata;
    public readonly string $createdAt;
    public readonly ?string $completedAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->payment = $this->str('payment') ?? '';
        $this->amount = $this->int('amount') ?? 0;
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->status = $this->str('status') ?? '';
        $this->reason = $this->str('reason');
        $this->failureReason = $this->str('failure_reason');
        $this->metadata = $this->arr('metadata') ?? [];
        $this->createdAt = $this->str('created_at') ?? '';
        $this->completedAt = $this->str('completed_at');
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function isSuccessful(): bool
    {
        return $this->status === 'succeeded';
    }
}
