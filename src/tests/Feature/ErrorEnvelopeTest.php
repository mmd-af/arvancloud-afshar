<?php

namespace Tests\Feature;

use App\Enums\ErrorCode;
use Tests\Support\CapacityScenario;
use Tests\TestCase;

class ErrorEnvelopeTest extends TestCase
{
    public function test_401_404_and_422_responses_return_standard_error_envelope(): void
    {
        $scenario = new CapacityScenario();
        $customer = $scenario->customer();

        $unauthorized = $this->getJson('/api/v1/capacity');
        $unauthorized->assertStatus(401)
            ->assertJsonStructure(['error' => ['code', 'message', 'details']])
            ->assertJsonPath('error.code', ErrorCode::UNKNOWN_CUSTOMER->value);

        $notFound = $this->getJson(
            '/api/v1/capacity-requests/' . $scenario->uuid(),
            $scenario->customerHeaders($customer),
        );
        $notFound->assertStatus(404)
            ->assertJsonStructure(['error' => ['code', 'message', 'details']])
            ->assertJsonPath('error.code', ErrorCode::NOT_FOUND->value);

        $unprocessable = $this->postJson(
            '/api/v1/capacity-requests',
            ['region' => '', 'items' => []],
            $scenario->customerHeaders($customer, $scenario->uuid()),
        );
        $unprocessable->assertStatus(422)
            ->assertJsonStructure(['error' => ['code', 'message', 'details']])
            ->assertJsonPath('error.code', ErrorCode::VALIDATION_ERROR->value);
    }
}
