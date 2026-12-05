<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Payment extends ApiResource
{
    public const TERMINAL_STATUSES = ['succeeded', 'failed', 'cancelled', 'expired', 'partially_refunded', 'refunded'];
    public const SUCCESSFUL_STATUSES = ['succeeded', 'partially_refunded', 'refunded'];

    public readonly string $id;
    public readonly string $status;
    public readonly int $amount;
    public readonly string $currency;
    public readonly int $amountRefunded;
    public readonly int $fee;
    public readonly int $net;
    public readonly PaymentCustomer $customer;
    public readonly ?string $channel;
    public readonly ?string $reference;
    public readonly ?string $description;
    public readonly ?string $paymentLink;
    /** @var array<string, mixed> */
    public readonly array $metadata;
    public readonly ?PaymentFailure $failure;
    public readonly bool $livemode;
    public readonly ?string $expiresAt;
    public readonly ?string $succeededAt;
    public readonly string $createdAt;
    public readonly string $updatedAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->status = $this->str('status') ?? '';
        $this->amount = $this->int('amount') ?? 0;
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->amountRefunded = $this->int('amount_refunded') ?? 0;
        $this->fee = $this->int('fee') ?? 0;
        $this->net = $this->int('net') ?? 0;
        $this->customer = PaymentCustomer::fromArray($this->arr('customer') ?? []);
        $this->channel = $this->str('channel');
        $this->reference = $this->str('reference');
        $this->description = $this->str('description');
        $this->paymentLink = $this->str('payment_link');
        $this->metadata = $this->arr('metadata') ?? [];
        $failure = $this->arr('failure');
        $this->failure = $failure === null ? null : PaymentFailure::fromArray($failure);
        $this->livemode = $this->bool('livemode') ?? false;
        $this->expiresAt = $this->str('expires_at');
        $this->succeededAt = $this->str('succeeded_at');
        $this->createdAt = $this->str('created_at') ?? '';
        $this->updatedAt = $this->str('updated_at') ?? '';
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, self::TERMINAL_STATUSES, true);
    }

    public function isSuccessful(): bool
    {
        return \in_array($this->status, self::SUCCESSFUL_STATUSES, true);
    }
}
