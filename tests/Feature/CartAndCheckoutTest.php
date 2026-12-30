<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Services\RajaOngkirService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use Tests\Concerns\KamakuTestData;
use Tests\TestCase;

class CartAndCheckoutTest extends TestCase
{
    use KamakuTestData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => '']);
    }

    public function test_postal_code_api_returns_matching_postal_code(): void
    {
        $this->getJson('/api/postal-code?kode_pos=40135')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('kode_pos', '40135')
            ->assertJsonPath('kelurahan_desa', 'Dago')
            ->assertJsonPath('kecamatan', 'Coblong');

        $this->getJson('/api/postal-code?kode_pos=40132')
            ->assertOk()
            ->assertJsonPath('found', true)
            ->assertJsonPath('kelurahan_desa', null)
            ->assertJsonCount(2, 'suggestions');

        $this->getJson('/api/postal-code?kode_pos=123')
            ->assertOk()
            ->assertJsonPath('found', false);
    }

    public function test_customer_cannot_update_or_delete_other_customers_address(): void
    {
        $owner = $this->createUser('customer');
        $other = $this->createUser('customer');
        $address = $this->createAddress($owner);

        $payload = [
            'label_alamat' => 'Kantor',
            'nama_penerima' => 'Penyusup',
            'no_telepon' => '081111111111',
            'rajaongkir_destination_id' => 99999,
            'kode_pos' => '40135',
            'provinsi' => 'Jawa Barat',
            'kota_kabupaten' => 'Kota Bandung',
            'kecamatan' => 'Coblong',
            'kelurahan_desa' => 'Dago',
            'alamat_rincian' => 'Jl. Ir. H. Juanda No. 1',
        ];

        $this->actingAs($other)->put("/customer/alamat/{$address->id}", $payload)->assertForbidden();
        $this->actingAs($other)->patch("/customer/alamat/{$address->id}/default")->assertForbidden();
        $this->actingAs($other)->delete("/customer/alamat/{$address->id}")->assertForbidden();
    }

    public function test_ots_checkout_enforces_zero_shipping_fee_server_side(): void
    {
        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $detail] = $this->createProductBundle([
            'event_id' => $event->id,
        ], [
            'harga_asli' => 200000,
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);

        $this->addCartItem($customer, $detail, 2);

        $response = $this->actingAs($customer)->post('/customer/checkout', [
            'metode_pemenuhan' => 'ots_event',
            'metode_pembayaran' => $this->activePaymentMethod(),
            'ongkos_kirim' => 999999,
        ]);

        $response->assertRedirect();
        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertSame('ots_event', $order->metode_pemenuhan);
        $this->assertSame(0, (int) $order->ongkos_kirim);
        $this->assertSame(400000, (int) $order->subtotal);
        $this->assertSame(400000 + (int) $order->biaya_admin_midtrans, (int) $order->total_bayar);
        $this->assertNull($order->snapshot_alamat_lengkap);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 2,
        ]);
        $this->assertDatabaseMissing('cart_items', ['user_id' => $customer->id]);
    }

    public function test_expedition_checkout_snapshots_address_immutably(): void
    {
        $this->mock(RajaOngkirService::class, function (MockInterface $mock): void {
            $mock->shouldReceive('resolveSelectedService')
                ->once()
                ->andReturn([
                    'code' => 'jne',
                    'service' => 'REG',
                    'cost' => 20000,
                    'etd' => '2-3',
                ]);
        });

        $customer = $this->createUser('customer');
        $address = $this->createAddress($customer, [
            'nama_penerima' => 'Budi Awal',
            'no_telepon' => '081234567890',
            'alamat_rincian' => 'Jl. Lama No. 1',
            'kode_pos' => '40132',
        ]);
        [$product,, $detail] = $this->createProductBundle([], [
            'harga_asli' => 150000,
            'berat_gram' => 300,
            'quantity' => 5,
            'quantity_terpakai' => 0,
        ]);

        $this->addCartItem($customer, $detail, 1);

        $this->actingAs($customer)->post('/customer/checkout', [
            'metode_pemenuhan' => 'ekspedisi',
            'metode_pembayaran' => $this->activePaymentMethod(),
            'user_address_id' => $address->id,
            'kurir' => 'jne',
            'layanan_kurir' => 'REG',
        ])->assertRedirect();

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        // Ubah alamat dan produk setelah checkout
        $address->update([
            'nama_penerima' => 'Budi Baru',
            'alamat_rincian' => 'Jl. Baru No. 99',
            'kode_pos' => '10310',
        ]);
        $product->update(['nama_produk' => 'Nama Produk Baru']);
        $detail->update(['harga_asli' => 999000]);

        $order->refresh();
        $item = $order->items()->firstOrFail();

        $this->assertSame('Budi Awal', $order->snapshot_nama_penerima);
        $this->assertStringContainsString('Jl. Lama No. 1', (string) $order->snapshot_alamat_lengkap);
        $this->assertSame('40132', $order->snapshot_kode_pos);
        $this->assertSame(150000, (int) $item->snapshot_harga_satuan);
        $this->assertNotSame('Nama Produk Baru', $item->snapshot_nama_produk);
    }

    public function test_checkout_rejects_coming_soon_or_closed_po_product(): void
    {
        $customer = $this->createUser('customer');
        $event = $this->createEvent();

        [,, $comingSoonDetail] = $this->createProductBundle([
            'event_id' => $event->id,
            'tanggal_buka_po' => now()->addDays(5),
            'tanggal_tutup_po' => now()->addDays(15),
        ]);

        $this->addCartItem($customer, $comingSoonDetail, 1);

        $this->actingAs($customer)
            ->post('/customer/checkout', [
                'metode_pemenuhan' => 'ots_event',
                'metode_pembayaran' => $this->activePaymentMethod(),
            ])
            ->assertRedirect(route('customer.cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);

        // Uji juga produk yang PO-nya sudah ditutup manual
        $comingSoonDetail->variant->product->update([
            'tanggal_buka_po' => now()->subDays(2),
            'tanggal_tutup_po' => now()->addDays(5),
            'is_po_open' => false,
        ]);

        $this->actingAs($customer)
            ->post('/customer/checkout', [
                'metode_pemenuhan' => 'ots_event',
                'metode_pembayaran' => $this->activePaymentMethod(),
            ])
            ->assertRedirect(route('customer.cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_rolls_back_when_quantity_exceeds_remaining_quota(): void
    {
        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $detail] = $this->createProductBundle([
            'event_id' => $event->id,
        ], [
            'quantity' => 3,
            'quantity_terpakai' => 2,
        ]);

        $this->addCartItem($customer, $detail, 2);

        $this->actingAs($customer)
            ->post('/customer/checkout', [
                'metode_pemenuhan' => 'ots_event',
                'metode_pembayaran' => $this->activePaymentMethod(),
            ])
            ->assertRedirect(route('customer.cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 2,
        ]);
    }

    public function test_customer_can_cancel_own_pending_order_and_release_quota(): void
    {
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);
        $order = $this->createOrderWithItem($customer, $detail, 2, [
            'payment_status' => 'pending',
            'order_status' => 'menunggu_pembayaran',
        ], true);

        $this->actingAs($customer)
            ->patch("/customer/pesanan-saya/{$order->id}/batal")
            ->assertRedirect(route('customer.orders.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 0,
        ]);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'status_lama' => 'menunggu_pembayaran',
            'status_baru' => 'dibatalkan',
        ]);
    }

    public function test_customer_cannot_cancel_paid_order_or_other_users_order(): void
    {
        $owner = $this->createUser('customer');
        $other = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);

        $paidOrder = $this->createOrderWithItem($owner, $detail, 2, [
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ], true);

        $this->actingAs($owner)
            ->patch("/customer/pesanan-saya/{$paidOrder->id}/batal")
            ->assertRedirect(route('customer.orders.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('orders', [
            'id' => $paidOrder->id,
            'order_status' => 'diproduksi',
        ]);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 2,
        ]);

        $this->actingAs($other)
            ->patch("/customer/pesanan-saya/{$paidOrder->id}/batal")
            ->assertForbidden();
    }

    public function test_mysql_triggers_block_invalid_variant_detail_values(): void
    {
        [, $variant, $detail] = $this->createProductBundle([], [
            'harga_asli' => 200000,
            'berat_gram' => 300,
            'quantity' => 5,
            'quantity_terpakai' => 0,
        ]);

        // quantity_terpakai > quantity
        $quotaBlocked = false;
        try {
            $detail->update(['quantity_terpakai' => 6]);
        } catch (QueryException $e) {
            $quotaBlocked = str_contains($e->getMessage(), 'QUANTITY_DETAIL_PENUH');
        }
        $this->assertTrue($quotaBlocked, 'Trigger QUANTITY_DETAIL_PENUH tidak terpanggil.');

        // harga_promo >= harga_asli
        $promoBlocked = false;
        try {
            $detail->update(['harga_promo' => 200000]);
        } catch (QueryException $e) {
            $promoBlocked = str_contains($e->getMessage(), 'HARGA_PROMO_TIDAK_VALID');
        }
        $this->assertTrue($promoBlocked, 'Trigger HARGA_PROMO_TIDAK_VALID tidak terpanggil.');

        // berat_gram = 0 saat insert
        $weightBlocked = false;
        try {
            $this->createVariantDetail($variant, ['berat_gram' => 0]);
        } catch (QueryException $e) {
            $weightBlocked = str_contains($e->getMessage(), 'BERAT_TIDAK_VALID');
        }
        $this->assertTrue($weightBlocked, 'Trigger BERAT_TIDAK_VALID tidak terpanggil.');
    }

    public function test_address_store_requires_rajaongkir_destination_id(): void
    {
        $customer = $this->createUser('customer');

        $this->actingAs($customer)
            ->post('/customer/alamat', [
                'label_alamat' => 'Rumah',
                'nama_penerima' => 'Budi',
                'no_telepon' => '081234567890',
                'kode_pos' => '40135',
                'provinsi' => 'Jawa Barat',
                'kota_kabupaten' => 'Kota Bandung',
                'kecamatan' => 'Coblong',
                'kelurahan_desa' => 'Dago',
                'alamat_rincian' => 'Jl. Dago No. 1',
            ])
            ->assertSessionHasErrors('rajaongkir_destination_id');
    }

    public function test_checkout_rejects_mixed_event_and_general_cart(): void
    {
        config(['midtrans.server_key' => '']);

        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $eventDetail] = $this->createProductBundle(['event_id' => $event->id]);
        [,, $generalDetail] = $this->createProductBundle(['event_id' => null]);

        $this->addCartItem($customer, $eventDetail, 1);
        $this->addCartItem($customer, $generalDetail, 1);

        $this->actingAs($customer)
            ->post('/customer/checkout', [
                'metode_pemenuhan' => 'ots_event',
                'metode_pembayaran' => $this->activePaymentMethod(),
            ])
            ->assertRedirect(route('customer.cart.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_partial_checkout_only_orders_and_removes_selected_group(): void
    {
        config(['midtrans.server_key' => '']);

        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $eventDetail] = $this->createProductBundle(['event_id' => $event->id]);
        [,, $generalDetail] = $this->createProductBundle(['event_id' => null]);

        $this->addCartItem($customer, $eventDetail, 1);
        $this->addCartItem($customer, $generalDetail, 1);

        $method = $this->activePaymentMethod();

        $this->actingAs($customer)
            ->withSession(['checkout_selected_items' => [$eventDetail->id]])
            ->post('/customer/checkout', [
                'metode_pemenuhan' => 'ots_event',
                'metode_pembayaran' => $method,
            ])
            ->assertRedirect();

        $order = Order::where('user_id', $customer->id)->firstOrFail();

        $this->assertSame($event->id, $order->event_id);
        $this->assertSame($method, $order->metode_pembayaran);
        $this->assertSame(
            (int) $order->subtotal + (int) $order->ongkos_kirim + (int) $order->biaya_admin_midtrans,
            (int) $order->total_bayar
        );

        $this->assertDatabaseMissing('cart_items', [
            'user_id' => $customer->id,
            'product_variant_detail_id' => $eventDetail->id,
        ]);
        $this->assertDatabaseHas('cart_items', [
            'user_id' => $customer->id,
            'product_variant_detail_id' => $generalDetail->id,
        ]);
    }

    public function test_general_only_cart_rejects_ots_event_checkout(): void
    {
        config(['midtrans.server_key' => '']);

        $customer = $this->createUser('customer');
        [,, $generalDetail] = $this->createProductBundle(['event_id' => null]);

        $this->addCartItem($customer, $generalDetail, 1);

        $this->actingAs($customer)
            ->post('/customer/checkout', [
                'metode_pemenuhan' => 'ots_event',
                'metode_pembayaran' => $this->activePaymentMethod(),
            ])
            ->assertSessionHasErrors('metode_pemenuhan');

        $this->assertDatabaseCount('orders', 0);
    }
}
