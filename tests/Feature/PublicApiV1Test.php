<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApiV1Test extends TestCase
{
    use RefreshDatabase;

    public function test_api_v1_public_endpoints_work_and_dashboard_is_removed(): void
    {
        $this->getJson('/api/v1/ping')->assertOk();
        $this->getJson('/api/v1/home')->assertOk();
        $this->getJson('/api/v1/products')->assertOk();
        $this->getJson('/api/v1/dashboard')->assertNotFound();
    }

    public function test_products_redirect_preserves_query_string(): void
    {
        config(['app.frontend_url' => 'http://localhost:3000']);

        $this->get('/products?tipe=event')
            ->assertRedirect('http://localhost:3000/products?tipe=event');
    }
}
