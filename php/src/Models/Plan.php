<?php

namespace SubTrack\Models;

/**
 * Plan
 *
 * Represents a subscription plan with price and interval metadata.
 */
class Plan
{
    private int $id = 0;
    private string $name = '';
    private float $price = 0.0;
    private string $interval = 'month';
    private bool $active = true;

    public function __construct(array $attributes = [])
    {
        $this->id = isset($attributes['id']) ? (int) $attributes['id'] : 0;
        $this->name = $attributes['name'] ?? '';
        $this->price = isset($attributes['price']) ? (float) $attributes['price'] : 0.0;
        $this->interval = $attributes['interval'] ?? 'month';
        $this->active = isset($attributes['active']) ? (bool) $attributes['active'] : true;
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
        return sprintf('%s (%s)', $this->name, number_format($this->price, 2));
    }

    public function __debugInfo(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'interval' => $this->interval,
            'active' => $this->active,
        ];
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'price' => $this->price,
            'interval' => $this->interval,
            'active' => $this->active,
        ];
    }
}
