<?php

namespace SubTrack\Models;

/**
 * Subscriber
 *
 * Represents a subscription record and demonstrates magic methods.
 */
class Subscriber
{
    private int $id = 0;
    private string $email = '';
    private int $planId = 0;
    private string $status = 'active';
    private ?string $createdAt = null;
    private ?string $cancelledAt = null;
    private ?string $planName = null;
    private ?float $planPrice = null;

    public function __construct(array $attributes = [])
    {
        $this->id = isset($attributes['id']) ? (int) $attributes['id'] : 0;
        $this->email = $attributes['email'] ?? '';
        $this->planId = isset($attributes['plan_id']) ? (int) $attributes['plan_id'] : 0;
        $this->status = $attributes['status'] ?? 'active';
        $this->createdAt = $attributes['created_at'] ?? null;
        $this->cancelledAt = $attributes['cancelled_at'] ?? null;
        $this->planName = $attributes['plan_name'] ?? null;
        $this->planPrice = isset($attributes['price']) ? (float) $attributes['price'] : null;
    }

    public function __get(string $name)
    {
        if (property_exists($this, $name)) {
            return $this->$name;
        }

        return null;
    }

    public function __set(string $name, $value): void
    {
        if (property_exists($this, $name)) {
            $this->$name = $value;
        }
    }

    public function __toString(): string
    {
        return sprintf('Subscriber #%d <%s> is %s', $this->id, $this->email, $this->status);
    }

    public function __debugInfo(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'planId' => $this->planId,
            'status' => $this->status,
            'createdAt' => $this->createdAt,
            'cancelledAt' => $this->cancelledAt,
            'planName' => $this->planName,
            'planPrice' => $this->planPrice,
        ];
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'email' => $this->email,
            'plan_id' => $this->planId,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'cancelled_at' => $this->cancelledAt,
            'plan_name' => $this->planName,
            'plan_price' => $this->planPrice,
        ];
    }
}
