<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class PaymentLink extends ApiResource
{
    public readonly string $id;
    public readonly string $url;
    public readonly string $title;
    public readonly ?string $description;
    public readonly string $amountType;
    public readonly ?int $amount;
    public readonly ?int $minAmount;
    public readonly ?int $maxAmount;
    public readonly string $currency;
    public readonly bool $collectName;
    public readonly bool $collectEmail;
    public readonly ?int $maxPayments;
    public readonly int $paidCount;
    public readonly int $paidAmount;
    public readonly ?string $expiresAt;
    public readonly string $status;
    public readonly string $state;
    public readonly ?string $successMessage;
    public readonly ?string $redirectUrl;
    public readonly ?string $logo;
    public readonly ?string $logoUrl;
    public readonly ?string $accentColor;
    public readonly bool $livemode;
    public readonly string $createdAt;
    public readonly string $updatedAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->url = $this->str('url') ?? '';
        $this->title = $this->str('title') ?? '';
        $this->description = $this->str('description');
        $this->amountType = $this->str('amount_type') ?? 'fixed';
        $this->amount = $this->int('amount');
        $this->minAmount = $this->int('min_amount');
        $this->maxAmount = $this->int('max_amount');
        $this->currency = $this->str('currency') ?? 'TZS';
        $this->collectName = $this->bool('collect_name') ?? false;
        $this->collectEmail = $this->bool('collect_email') ?? false;
        $this->maxPayments = $this->int('max_payments');
        $this->paidCount = $this->int('paid_count') ?? 0;
        $this->paidAmount = $this->int('paid_amount') ?? 0;
        $this->expiresAt = $this->str('expires_at');
        $this->status = $this->str('status') ?? '';
        $this->state = $this->str('state') ?? '';
        $this->successMessage = $this->str('success_message');
        $this->redirectUrl = $this->str('redirect_url');
        $this->logo = $this->str('logo');
        $this->logoUrl = $this->str('logo_url');
        $this->accentColor = $this->str('accent_color');
        $this->livemode = $this->bool('livemode') ?? false;
        $this->createdAt = $this->str('created_at') ?? '';
        $this->updatedAt = $this->str('updated_at') ?? '';
    }
}
