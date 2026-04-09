<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SubTrack\Models\Metric;

class MetricsTest extends TestCase
{
    public function testMetricCreation(): void
    {
        $attributes = [
            'mrr' => 150.50,
            'churn_rate' => 5.25,
            'active_count' => 10,
            'plan_breakdown' => '{"Basic": 5, "Pro": 3, "Enterprise": 2}',
            'calculated_at' => '2023-01-01 12:00:00',
        ];

        $metric = new Metric($attributes);

        $this->assertEquals(150.50, $metric->mrr);
        $this->assertEquals(5.25, $metric->churnRate);
        $this->assertEquals(10, $metric->activeCount);
        $this->assertEquals(['Basic' => 5, 'Pro' => 3, 'Enterprise' => 2], $metric->planBreakdown);
        $this->assertEquals('2023-01-01 12:00:00', $metric->calculatedAt);
    }

    public function testMetricToString(): void
    {
        $metric = new Metric(['mrr' => 200.00, 'active_count' => 15, 'churn_rate' => 3.50]);
        $expected = 'MRR: $200.00, Active: 15, Churn Rate: 3.50%';
        $this->assertEquals($expected, (string) $metric);
    }

    public function testMetricDebugInfo(): void
    {
        $metric = new Metric(['mrr' => 100.00, 'active_count' => 8]);
        $debug = $metric->__debugInfo();
        $this->assertArrayHasKey('mrr', $debug);
        $this->assertArrayHasKey('activeCount', $debug);
        $this->assertEquals(100.00, $debug['mrr']);
        $this->assertEquals(8, $debug['activeCount']);
    }

    public function testMetricToArray(): void
    {
        $attributes = ['mrr' => 250.75, 'churn_rate' => 2.10, 'active_count' => 20];
        $metric = new Metric($attributes);
        $array = $metric->toArray();
        $this->assertEquals(250.75, $array['mrr']);
        $this->assertEquals(2.10, $array['churn_rate']);
        $this->assertEquals(20, $array['active_count']);
    }

    public function testMetricWithEmptyPlanBreakdown(): void
    {
        $metric = new Metric(['plan_breakdown' => null]);
        $this->assertEquals([], $metric->planBreakdown);
    }
}
