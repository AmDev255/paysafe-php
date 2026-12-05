<?php

declare(strict_types=1);

namespace PaySafe\Model;

class ControlNumber extends ApiResource
{
    public const TERMINAL_STATUSES = ['paid', 'expired', 'cancelled'];

    public readonly string $id;
    public readonly string $number;
    public readonly string $formatted;
    public readonly ?string $batch;
    public readonly ?string $customer;
    public readonly ControlNumberPayer $payer;
    public readonly string $title;
    public readonly ?string $description;
    public readonly ?string $reference;
    public readonly ?string $paymentType;
    public readonly string $mode;
    public readonly int $amount;
    public readonly int $paidAmount;
    public readonly int $balance;
    public readonly int $progressPercent;
    public readonly string $currency;
    public readonly int $paymentCount;
    public readonly string $status;
    public readonly string $paymentStatus;
    public readonly ?string $notes;
    /** @var array<string, mixed>|null */
    public readonly ?array $metadata;
    public readonly string $issuedAt;
    public readonly ?string $expiresAt;
    public readonly ?string $paidAt;
    public readonly ?string $lastPaidAt;
    public readonly ?string $cancelledAt;
    public readonly ?string $cancelReason;
    public readonly string $payUrl;
    public readonly bool $livemode;
    public readonly ?string $image;
    public readonly ?string $imageUrl;
    public readonly string $createdAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->number = $this->str('number') ?? '';
        $this->formatted = $this->str('formatted') ?? '';
        $this->batch = $this->str('batch');
        $this->customer = $this->str('customer');
        $this->payer = ControlNumberPayer::fromArray($this->arr('payer') ?? []);
        $this->title = $this->str('title') ?? '';
        $this->description = $this->str('description');
        $this->reference = $this->str('reference');
        $this->paymentType = $this->str('payment_type');
        $this->mode = $this->str('mode') ?? 'full';
        $this->amount = $this->int('amount') ?? 0;
        $this->paidAmount = $this->int('paid_amount') ?? 0;
        $this->balance = $this->int('balance') ?? 0;
        $this->progressPercent = $this->int('progress_percent') ?? 0;
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->paymentCount = $this->int('payment_count') ?? 0;
        $this->status = $this->str('status') ?? '';
        $this->paymentStatus = $this->str('payment_status') ?? '';
        $this->notes = $this->str('notes');
        $this->metadata = $this->arr('metadata');
        $this->issuedAt = $this->str('issued_at') ?? '';
        $this->expiresAt = $this->str('expires_at');
        $this->paidAt = $this->str('paid_at');
        $this->lastPaidAt = $this->str('last_paid_at');
        $this->cancelledAt = $this->str('cancelled_at');
        $this->cancelReason = $this->str('cancel_reason');
        $this->payUrl = $this->str('pay_url') ?? '';
        $this->livemode = $this->bool('livemode') ?? false;
        $this->image = $this->str('image');
        $this->imageUrl = $this->str('image_url');
        $this->createdAt = $this->str('created_at') ?? '';
    }

    public function isTerminal(): bool
    {
        return \in_array($this->status, self::TERMINAL_STATUSES, true);
    }
}
