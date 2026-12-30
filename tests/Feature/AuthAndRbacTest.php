<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KamakuTestData;
use Tests\TestCase;

class AuthAndRbacTest extends TestCase
{
    use KamakuTestData;
    use RefreshDatabase;

    public function test_customer_registration_always_assigns_customer_role(): void
    {
        $response = $this->post('/register', [
            'name' => 'Pembeli Kamaku',
            'email' => 'pembeli@example.com',
            'phone' => '081234567890',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 'admin',
        ]);

        $response->assertRedirect($this->customerRedirectTarget());
        $this->assertAuthenticated();
        $this->assertDatabaseHas('users', [
            'email' => 'pembeli@example.com',
            'phone' => '081234567890',
            'role' => 'customer',
        ]);
    }

    public function test_valid_users_are_redirected_based_on_role(): void
    {
        $cases = [
            ['role' => 'customer', 'expected' => $this->customerRedirectTarget()],
            ['role' => 'admin', 'expected' => route('admin.dashboard')],
            ['role' => 'owner', 'expected' => route('owner.dashboard')],
        ];

        foreach ($cases as $case) {
            $user = $this->createUser($case['role']);

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
            ]);

            $this->assertAuthenticatedAs($user);
            $response->assertRedirect($case['expected']);

            $this->post('/logout');
            $this->assertGuest();
        }
    }

    public function test_login_fails_with_invalid_password(): void
    {
        $user = $this->createUser('customer');

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'salah-password',
        ]);

        $response->assertRedirect('/login');
        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_customer_receives_403_on_admin_and_owner_dashboards(): void
    {
        $customer = $this->createUser('customer');

        $this->actingAs($customer)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($customer)->get('/owner/dashboard')->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_for_protected_routes(): void
    {
        $this->get('/admin/dashboard')->assertRedirect('/login');
        $this->get('/owner/dashboard')->assertRedirect('/login');
        $this->get('/customer/pesanan-saya')->assertRedirect('/login');
        $this->get('/customer/alamat')->assertRedirect('/login');
        $this->get('/customer/checkout')->assertRedirect('/login');
    }

    public function test_owner_cannot_perform_admin_write_actions(): void
    {
        $owner = $this->createUser('owner');
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle();
        $order = $this->createOrderWithItem($customer, $detail);

        $this->actingAs($owner)->post('/admin/products', [])->assertForbidden();
        $this->actingAs($owner)->post('/admin/events', [])->assertForbidden();
        $this->actingAs($owner)->patch("/admin/orders/{$order->id}", [
            'order_status' => 'diproduksi',
        ])->assertForbidden();
    }

    public function test_owner_cannot_read_admin_pages(): void
    {
        $owner = $this->createUser('owner');

        $this->actingAs($owner)->get('/admin/dashboard')->assertForbidden();
        $this->actingAs($owner)->get('/admin/products')->assertForbidden();
        $this->actingAs($owner)->get('/admin/orders')->assertForbidden();
    }

    public function test_auth_session_returns_user_with_no_store_header(): void
    {
        $guestResponse = $this->getJson('/auth/session');
        $guestResponse->assertOk()
            ->assertJsonPath('authenticated', false)
            ->assertJsonPath('user', null)
            ->assertJsonStructure(['authenticated', 'user', 'csrf_token']);

        $customer = $this->createUser('customer');
        $authResponse = $this->actingAs($customer)->getJson('/auth/session');

        $authResponse->assertOk()
            ->assertJsonPath('authenticated', true)
            ->assertJsonPath('user.role', 'customer');

        $cacheControl = (string) $authResponse->headers->get('Cache-Control');
        $this->assertStringContainsString('no-store', $cacheControl);
        $this->assertStringContainsString('private', $cacheControl);
    }

    public function test_customer_login_respects_intended_customer_url(): void
    {
        config(['app.frontend_url' => 'http://localhost:3000']);
        $customer = $this->createUser('customer', [
            'password' => bcrypt('password123'),
        ]);

        $this->withSession(['url.intended' => url('/customer/pesanan-saya')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password123',
            ])
            ->assertRedirect(url('/customer/pesanan-saya'));

        $this->post('/logout');

        $this->withSession(['url.intended' => url('/admin/dashboard')])
            ->post('/login', [
                'email' => $customer->email,
                'password' => 'password123',
            ])
            ->assertRedirect('http://localhost:3000');
    }
}
