<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Topup extends ApiResource
{
    public readonly string $id;
    public readonly string $status;
    public readonly int $amount;
    public readonly string $currency;
    public readonly ?int $fee;
    public readonly ?int $net;
    public readonly ?string $phone;
    public readonly bool $prompt;
    public readonly ?TopupCheckout $checkout;
    public readonly ?string $reference;
    public readonly ?string $description;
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
        $this->fee = $this->int('fee');
        $this->net = $this->int('net');
        $this->phone = $this->str('phone');
        $this->prompt = $this->bool('prompt') ?? true;
        $checkout = $this->arr('checkout');
        $this->checkout = $checkout === null ? null : TopupCheckout::fromArray($checkout);
        $this->reference = $this->str('reference');
        $this->description = $this->str('description');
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
        return \in_array($this->status, Payment::TERMINAL_STATUSES, true);
    }

    public function isSuccessful(): bool
    {
        return \in_array($this->status, Payment::SUCCESSFUL_STATUSES, true);
    }
}
