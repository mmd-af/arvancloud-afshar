<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use RuntimeException;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class ResilienceRateLimitTest extends TestCase
{
    public function test_hold_succeeds_with_201_and_logs_warning_when_rate_limiter_fails(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 20);

        RateLimiter::shouldReceive('tooManyAttempts')
            ->once()
            ->andThrow(new RuntimeException('Redis connection refused'));

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(fn(string $message): bool => str_contains(strtolower($message), 'rate limiter'));

        $response = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 2]]],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $response->assertStatus(201);
    }

    public function test_exceeding_configured_rate_limit_returns_429_with_retry_after_header(): void
    {
        $scenario = new CapacityScenario();
        $region = $scenario->region();
        $vcpu = $scenario->resourceType();
        $scenario->capacity($region, $vcpu, total: 20);
        $customer = $scenario->customer();
        $scenario->limit($customer, $vcpu, maxAmount: 20);

        config(['capacity.rate_limit_per_minute.customer' => 1]);
        RateLimiter::clear("rate_limit:customer:{$customer->id}");

        $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 1]]],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        )->assertStatus(201);

        $limited = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => $region->code, 'items' => [['resource' => $vcpu->code, 'quantity' => 1]]],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );

        $limited->assertStatus(429)
            ->assertHeader('Retry-After')
            ->assertJsonPath('error.code', ErrorCode::RATE_LIMITED->value);

        $this->assertGreaterThanOrEqual(1, (int)$limited->headers->get('Retry-After'));
    }
}
