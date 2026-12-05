<?php

declare(strict_types=1);

namespace PaySafe\Model;

use PaySafe\Http\ApiResponse;

/**
 * @phpstan-consistent-constructor
 */
abstract class ApiResource implements \JsonSerializable
{
    public ?ApiResponse $lastResponse = null;

    /**
     * @param array<string, mixed> $raw
     */
    public function __construct(protected readonly array $raw)
    {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data, ?ApiResponse $response = null): static
    {
        $resource = new static($data);
        $resource->lastResponse = $response;

        return $resource;
    }

    /**
     * The object exactly as the API returned it, including fields this SDK version does not model.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->raw;
    }

    public function get(string $field): mixed
    {
        return $this->raw[$field] ?? null;
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->raw;
    }

    public function requestId(): ?string
    {
        return $this->lastResponse?->requestId();
    }

    protected function str(string $field): ?string
    {
        $value = $this->raw[$field] ?? null;

        return \is_string($value) ? $value : null;
    }

    protected function int(string $field): ?int
    {
        $value = $this->raw[$field] ?? null;
        if (\is_int($value)) {
            return $value;
        }

        return \is_float($value) && floor($value) === $value ? (int) $value : null;
    }

    protected function bool(string $field): ?bool
    {
        $value = $this->raw[$field] ?? null;

        return \is_bool($value) ? $value : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    protected function arr(string $field): ?array
    {
        $value = $this->raw[$field] ?? null;

        return \is_array($value) ? $value : null;
    }

    public function dateTime(string $field): ?\DateTimeImmutable
    {
        $value = $this->str($field);
        if ($value === null) {
            return null;
        }
        try {
            return new \DateTimeImmutable($value);
        } catch (\Exception) {
            return null;
        }
    }
}
