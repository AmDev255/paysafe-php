<?php

declare(strict_types=1);

namespace PaySafe\Model;

final class WebhookDelivery extends ApiResource
{
    public readonly string $id;
    public readonly string $endpointId;
    public readonly string $eventId;
    public readonly int $attempt;
    public readonly string $status;
    public readonly bool $isReplay;
    public readonly ?int $responseStatus;
    public readonly ?string $responseBody;
    public readonly ?int $latencyMs;
    public readonly ?string $error;
    public readonly string $scheduledAt;
    public readonly ?string $deliveredAt;
    public readonly ?string $nextRetryAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->endpointId = $this->str('endpoint_id') ?? '';
        $this->eventId = $this->str('event_id') ?? '';
        $this->attempt = $this->int('attempt') ?? 0;
        $this->status = $this->str('status') ?? '';
        $this->isReplay = $this->bool('is_replay') ?? false;
        $this->responseStatus = $this->int('response_status');
        $this->responseBody = $this->str('response_body');
        $this->latencyMs = $this->int('latency_ms');
        $this->error = $this->str('error');
        $this->scheduledAt = $this->str('scheduled_at') ?? '';
        $this->deliveredAt = $this->str('delivered_at');
        $this->nextRetryAt = $this->str('next_retry_at');
    }
}
