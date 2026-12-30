<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_the_application_returns_a_successful_response(): void
    {
        $frontendUrl = rtrim((string) config('app.frontend_url'), '/');
        $response = $this->get('/');

        if ($frontendUrl !== '') {
            $response->assertRedirect($frontendUrl);
        } else {
            $response->assertOk();
        }
    }
}
