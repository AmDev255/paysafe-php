<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class Customer extends ApiResource
{
    public readonly string $id;
    public readonly string $phone;
    public readonly ?string $name;
    public readonly ?string $email;
    public readonly ?int $totalPaid;
    public readonly ?int $paymentCount;
    public readonly ?string $firstSeenAt;
    public readonly ?string $lastSeenAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->phone = $this->str('phone') ?? '';
        $this->name = $this->str('name');
        $this->email = $this->str('email');
        $this->totalPaid = $this->int('total_paid');
        $this->paymentCount = $this->int('payment_count');
        $this->firstSeenAt = $this->str('first_seen_at');
        $this->lastSeenAt = $this->str('last_seen_at');
    }
}
