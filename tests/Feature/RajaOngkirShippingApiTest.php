<?php

namespace Tests\Feature;

use App\Services\RajaOngkirService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KamakuTestData;
use Tests\TestCase;

class RajaOngkirShippingApiTest extends TestCase
{
    use KamakuTestData;
    use RefreshDatabase;

    public function test_guest_cannot_access_shipping_api(): void
    {
        $this->getJson('/api/shipping/destinations')->assertUnauthorized();
        $this->postJson('/api/shipping/cost')->assertUnauthorized();
    }

    public function test_shipping_api_throttles_after_30_requests_per_minute(): void
    {
        $customer = $this->createUser('customer');

        $this->mock(RajaOngkirService::class, function ($mock): void {
            $mock->shouldReceive('searchDestination')
                ->with('dago', 10)
                ->andReturn([]);
        });

        for ($i = 0; $i < 30; $i++) {
            $this->actingAs($customer)
                ->getJson('/api/shipping/destinations?q=dago')
                ->assertStatus(200);
        }

        $this->actingAs($customer)
            ->getJson('/api/shipping/destinations?q=dago')
            ->assertTooManyRequests();
    }
}
