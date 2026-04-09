<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SubTrack\Models\Subscriber;

class SubscriberTest extends TestCase
{
    public function testSubscriberCreation(): void
    {
        $attributes = [
            'id' => 1,
            'email' => 'test@example.com',
            'plan_id' => 2,
            'status' => 'active',
            'created_at' => '2023-01-01 12:00:00',
            'plan_name' => 'Pro',
            'price' => 29.99,
        ];

        $subscriber = new Subscriber($attributes);

        $this->assertEquals(1, $subscriber->id);
        $this->assertEquals('test@example.com', $subscriber->email);
        $this->assertEquals(2, $subscriber->planId);
        $this->assertEquals('active', $subscriber->status);
        $this->assertEquals('2023-01-01 12:00:00', $subscriber->createdAt);
        $this->assertEquals('Pro', $subscriber->planName);
        $this->assertEquals(29.99, $subscriber->planPrice);
    }

    public function testSubscriberToString(): void
    {
        $subscriber = new Subscriber(['id' => 123, 'email' => 'user@test.com', 'status' => 'active']);
        $expected = 'Subscriber #123 <user@test.com> is active';
        $this->assertEquals($expected, (string) $subscriber);
    }

    public function testSubscriberDebugInfo(): void
    {
        $subscriber = new Subscriber(['id' => 1, 'email' => 'debug@test.com']);
        $debug = $subscriber->__debugInfo();
        $this->assertArrayHasKey('id', $debug);
        $this->assertArrayHasKey('email', $debug);
        $this->assertEquals(1, $debug['id']);
        $this->assertEquals('debug@test.com', $debug['email']);
    }

    public function testSubscriberToArray(): void
    {
        $attributes = ['id' => 5, 'email' => 'array@test.com', 'plan_id' => 1, 'status' => 'cancelled'];
        $subscriber = new Subscriber($attributes);
        $array = $subscriber->toArray();
        $this->assertEquals(5, $array['id']);
        $this->assertEquals('array@test.com', $array['email']);
        $this->assertEquals(1, $array['plan_id']);
        $this->assertEquals('cancelled', $array['status']);
    }

    public function testSubscriberMagicGetSet(): void
    {
        $subscriber = new Subscriber();
        $subscriber->email = 'magic@test.com';
        $this->assertEquals('magic@test.com', $subscriber->email);
        $this->assertNull($subscriber->nonexistent);
    }
}
