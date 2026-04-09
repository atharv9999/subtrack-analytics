<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\MockObject\MockObject;
use SubTrack\Api\SubscriberController;
use SubTrack\Api\MetricsController;
use SubTrack\Api\PlanController;
use SubTrack\Api\EventController;
use SubTrack\Database\ODBCConnection;

class ApiTest extends TestCase
{
    private MockObject $dbMock;

    protected function setUp(): void
    {
        $this->dbMock = $this->createMock(ODBCConnection::class);
    }

    public function testSubscriberControllerIndex(): void
    {
        $this->dbMock->expects($this->once())
            ->method('query')
            ->willReturn($this->createMock(\stdClass::class)); // Mock result

        $this->dbMock->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                ['id' => 1, 'email' => 'test@example.com', 'status' => 'active']
            ]);

        $controller = new SubscriberController($this->dbMock);
        $result = $controller->index();

        $this->assertArrayHasKey('data', $result);
        $this->assertCount(1, $result['data']);
        $this->assertEquals(1, $result['data'][0]['id']);
    }

    public function testMetricsControllerIndex(): void
    {
        $this->dbMock->expects($this->once())
            ->method('query')
            ->willReturn($this->createMock(\stdClass::class));

        $this->dbMock->expects($this->once())
            ->method('fetchOne')
            ->willReturn([
                'mrr' => 100.00,
                'active_count' => 5,
                'churn_rate' => 2.50
            ]);

        $controller = new MetricsController($this->dbMock);
        $result = $controller->index();

        $this->assertArrayHasKey('data', $result);
        $this->assertEquals(100.00, $result['data']['mrr']);
        $this->assertEquals(5, $result['data']['active_count']);
    }

    public function testPlanControllerIndex(): void
    {
        $this->dbMock->expects($this->once())
            ->method('query')
            ->willReturn($this->createMock(\stdClass::class));

        $this->dbMock->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                ['id' => 1, 'name' => 'Basic', 'price' => 9.99]
            ]);

        $controller = new PlanController($this->dbMock);
        $result = $controller->index();

        $this->assertArrayHasKey('data', $result);
        $this->assertCount(1, $result['data']);
        $this->assertEquals('Basic', $result['data'][0]['name']);
    }

    public function testEventControllerIndex(): void
    {
        $this->dbMock->expects($this->once())
            ->method('query')
            ->willReturn($this->createMock(\stdClass::class));

        $this->dbMock->expects($this->once())
            ->method('fetchAll')
            ->willReturn([
                ['id' => 1, 'event_type' => 'subscribed', 'subscriber_email' => 'test@example.com']
            ]);

        $controller = new EventController($this->dbMock);
        $result = $controller->index();

        $this->assertArrayHasKey('data', $result);
        $this->assertCount(1, $result['data']);
        $this->assertEquals('subscribed', $result['data'][0]['event_type']);
    }

    public function testSubscriberControllerStoreSuccess(): void
    {
        $this->dbMock->expects($this->exactly(2))
            ->method('query')
            ->willReturnOnConsecutiveCalls(
                $this->createMock(\stdClass::class), // fetch plan
                $this->createMock(\stdClass::class)  // insert
            );

        $this->dbMock->expects($this->exactly(2))
            ->method('fetchOne')
            ->willReturnOnConsecutiveCalls(
                ['id' => 1, 'name' => 'Basic', 'price' => 9.99], // plan
                ['id' => 123, 'email' => 'new@example.com'] // subscriber
            );

        $this->dbMock->expects($this->once())
            ->method('insert')
            ->willReturn(123);

        $controller = new SubscriberController($this->dbMock);
        $result = $controller->store(['email' => 'new@example.com', 'plan_id' => 1]);

        $this->assertArrayHasKey('subscriber', $result);
        $this->assertEquals(123, $result['subscriber']['id']);
    }

    public function testSubscriberControllerStoreInvalidEmail(): void
    {
        $controller = new SubscriberController($this->dbMock);
        $this->expectException(Exception::class);
        $this->expectExceptionMessage('A valid email is required.');
        $controller->store(['email' => 'invalid-email', 'plan_id' => 1]);
    }
}
