<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class ControlNumberEntry extends ApiResource
{
    public readonly string $id;
    public readonly string $controlNumber;
    public readonly string $source;
    public readonly ?string $payment;
    public readonly int $amount;
    public readonly string $currency;
    public readonly string $method;
    public readonly ?string $providerReference;
    public readonly string $paidAt;
    public readonly string $status;
    public readonly ?string $receiptNumber;
    public readonly ?string $recordedBy;
    public readonly ?string $verifiedBy;
    public readonly ?string $verifiedAt;
    public readonly ?string $rejectedAt;
    public readonly ?string $rejectReason;
    public readonly ?string $reversedAt;
    public readonly ?string $reverseReason;
    public readonly ?string $note;
    public readonly string $createdAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->controlNumber = $this->str('control_number') ?? '';
        $this->source = $this->str('source') ?? '';
        $this->payment = $this->str('payment');
        $this->amount = $this->int('amount') ?? 0;
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->method = $this->str('method') ?? '';
        $this->providerReference = $this->str('provider_reference');
        $this->paidAt = $this->str('paid_at') ?? '';
        $this->status = $this->str('status') ?? '';
        $this->receiptNumber = $this->str('receipt_number');
        $this->recordedBy = $this->str('recorded_by');
        $this->verifiedBy = $this->str('verified_by');
        $this->verifiedAt = $this->str('verified_at');
        $this->rejectedAt = $this->str('rejected_at');
        $this->rejectReason = $this->str('reject_reason');
        $this->reversedAt = $this->str('reversed_at');
        $this->reverseReason = $this->str('reverse_reason');
        $this->note = $this->str('note');
        $this->createdAt = $this->str('created_at') ?? '';
    }
}
