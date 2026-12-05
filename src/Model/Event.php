<?php

declare(strict_types=1);

namespace PaySafe\Model;

class Event extends ApiResource
{
    public readonly string $id;
    public readonly string $type;
    public readonly string $apiVersion;
    public readonly bool $livemode;
    public readonly int $created;
    public readonly string $createdAt;
    /** @var array<string, mixed> */
    public readonly array $data;
    /** @var list<WebhookDelivery> */
    public readonly array $deliveries;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->type = $this->str('type') ?? '';
        $this->apiVersion = $this->str('api_version') ?? '';
        $this->livemode = $this->bool('livemode') ?? false;
        $this->created = $this->int('created') ?? 0;
        $this->createdAt = $this->str('created_at') ?? '';
        $this->data = $this->arr('data') ?? [];
        $deliveries = [];
        foreach ($this->arr('deliveries') ?? [] as $delivery) {
            if (\is_array($delivery)) {
                $deliveries[] = new WebhookDelivery($delivery);
            }
        }
        $this->deliveries = $deliveries;
    }

    /**
     * The resource the event is about, as a plain array.
     *
     * @return array<string, mixed>
     */
    public function dataObject(): array
    {
        $object = $this->data['object'] ?? null;

        return \is_array($object) ? $object : [];
    }

    public function resourceType(): string
    {
        return explode('.', $this->type, 2)[0];
    }

    public function payment(): ?Payment
    {
        return $this->resourceType() === 'payment' ? new Payment($this->dataObject()) : null;
    }

    public function refund(): ?Refund
    {
        return $this->resourceType() === 'refund' ? new Refund($this->dataObject()) : null;
    }

    public function transfer(): ?Transfer
    {
        return $this->resourceType() === 'transfer' ? new Transfer($this->dataObject()) : null;
    }

    public function controlNumber(): ?ControlNumber
    {
        return $this->resourceType() === 'control_number' ? new ControlNumber($this->dataObject()) : null;
    }
}
