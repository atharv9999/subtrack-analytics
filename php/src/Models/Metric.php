<?php

namespace SubTrack\Models;

/**
 * Metric
 *
 * Represents a snapshot of calculated metrics for the dashboard.
 */
class Metric
{
    private float $mrr = 0.0;
    private float $churnRate = 0.0;
    private int $activeCount = 0;
    private array $planBreakdown = [];
    private ?string $calculatedAt = null;

    public function __construct(array $attributes = [])
    {
        $this->mrr = isset($attributes['mrr']) ? (float) $attributes['mrr'] : 0.0;
        $this->churnRate = isset($attributes['churn_rate']) ? (float) $attributes['churn_rate'] : 0.0;
        $this->activeCount = isset($attributes['active_count']) ? (int) $attributes['active_count'] : 0;
        $this->planBreakdown = isset($attributes['plan_breakdown'])
            ? json_decode((string) $attributes['plan_breakdown'], true) ?? []
            : [];
        $this->calculatedAt = $attributes['calculated_at'] ?? null;
    }

    public function __get(string $name)
    {
        if (property_exists($this, $name)) {
            return $this->$name;
        }

        return null;
    }

    public function __toString(): string
    {
        return sprintf('MRR: $%s, Active: %d, Churn Rate: %s%%',
            number_format($this->mrr, 2),
            $this->activeCount,
            number_format($this->churnRate, 2)
        );
    }

    public function __debugInfo(): array
    {
        return [
            'mrr' => $this->mrr,
            'churnRate' => $this->churnRate,
            'activeCount' => $this->activeCount,
            'planBreakdown' => $this->planBreakdown,
            'calculatedAt' => $this->calculatedAt,
        ];
    }

    public function toArray(): array
    {
        return [
            'mrr' => $this->mrr,
            'churn_rate' => $this->churnRate,
            'active_count' => $this->activeCount,
            'plan_breakdown' => $this->planBreakdown,
            'calculated_at' => $this->calculatedAt,
        ];
    }
}
