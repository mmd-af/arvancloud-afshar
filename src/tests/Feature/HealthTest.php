<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Redis;
use RuntimeException;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_returns_200_ok_when_database_and_redis_are_up(): void
    {
        Redis::shouldReceive('connection->ping')
            ->once()
            ->andReturn('PONG');

        $this->getJson('/health')
            ->assertStatus(200)
            ->assertExactJson([
                'status' => 'ok',
                'checks' => [
                    'database' => 'up',
                    'redis' => 'up',
                ],
            ]);
    }

    public function test_health_returns_200_degraded_when_redis_fails(): void
    {
        Redis::shouldReceive('connection->ping')
            ->once()
            ->andThrow(new RuntimeException('Redis connection refused'));

        $this->getJson('/health')
            ->assertStatus(200)
            ->assertExactJson([
                'status' => 'degraded',
                'checks' => [
                    'database' => 'up',
                    'redis' => 'down',
                ],
            ]);
    }
}
