<?php

declare(strict_types=1);

namespace PaySafe\Model;

class WebhookEndpoint extends ApiResource
{
    public readonly string $id;
    public readonly bool $livemode;
    public readonly string $url;
    public readonly ?string $description;
    /** @var list<string> */
    public readonly array $events;
    public readonly string $status;
    public readonly int $failureStreak;
    public readonly ?string $disabledReason;
    public readonly ?string $disabledAt;
    public readonly string $createdAt;
    public readonly string $updatedAt;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(array $raw)
    {
        parent::__construct($raw);
        $this->id = $this->str('id') ?? '';
        $this->livemode = $this->bool('livemode') ?? false;
        $this->url = $this->str('url') ?? '';
        $this->description = $this->str('description');
        $events = [];
        foreach ($this->arr('events') ?? [] as $event) {
            if (\is_string($event)) {
                $events[] = $event;
            }
        }
        $this->events = $events;
        $this->status = $this->str('status') ?? '';
        $this->failureStreak = $this->int('failure_streak') ?? 0;
        $this->disabledReason = $this->str('disabled_reason');
        $this->disabledAt = $this->str('disabled_at');
        $this->createdAt = $this->str('created_at') ?? '';
        $this->updatedAt = $this->str('updated_at') ?? '';
    }

    public function isEnabled(): bool
    {
        return $this->status === 'ENABLED';
    }
}
