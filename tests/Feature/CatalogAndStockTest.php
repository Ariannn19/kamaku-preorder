<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\KamakuTestData;
use Tests\TestCase;

class CatalogAndStockTest extends TestCase
{
    use KamakuTestData;
    use RefreshDatabase;

    public function test_admin_can_create_event_with_banner_and_category(): void
    {
        Storage::fake('public');
        $admin = $this->createUser('admin');

        $this->actingAs($admin)->post('/admin/categories', [
            'nama_kategori' => 'Kemeja Batik',
        ])->assertRedirect();

        $this->assertDatabaseHas('categories', [
            'nama_kategori' => 'Kemeja Batik',
        ]);

        $response = $this->actingAs($admin)->post('/admin/events', [
            'nama_event' => 'Papandayan Jazz 2027',
            'deskripsi' => 'Event pameran batik Kamaku.',
            'tanggal_mulai' => '2027-02-01 09:00:00',
            'tanggal_berakhir' => '2027-02-10 21:00:00',
            'lokasi_booth_ots' => 'Booth Utama Bandung',
            'is_po_open' => true,
            'banner_event' => UploadedFile::fake()->image('banner.jpg'),
        ]);

        $response->assertRedirect(route('admin.events.index'));
        $this->assertDatabaseHas('events', [
            'nama_event' => 'Papandayan Jazz 2027',
            'lokasi_booth_ots' => 'Booth Utama Bandung',
            'is_po_open' => 1,
        ]);
    }

    public function test_admin_can_create_scheduled_po_and_general_po_catalogs(): void
    {
        $admin = $this->createUser('admin');
        $category = $this->createCategory();
        $event = $this->createEvent([
            'tanggal_mulai' => '2027-01-01 00:00:00',
            'tanggal_berakhir' => '2027-01-20 23:59:00',
        ]);

        // 1. Produk Event terjadwal
        $this->actingAs($admin)->post('/admin/products', [
            'event_id' => $event->id,
            'categories' => [$category->id],
            'nama_produk' => 'Kemeja Event Terjadwal',
            'narasi' => 'Deskripsi produk event.',
            'isi_paket' => '1 pcs kemeja',
            'tagline' => 'Edisi terbatas',
            'estimasi_produksi' => '14 hari kerja',
            'ikuti_jadwal_event' => false,
            'tanggal_buka_po' => '2027-01-02 09:00:00',
            'tanggal_tutup_po' => '2027-01-15 23:59:00',
            'is_po_open' => true,
            'status_katalog' => 'aktif',
            'variants' => [[
                'nama_varian' => 'Navy',
                'details' => [[
                    'spesifikasi' => 'Ukuran L',
                    'harga_asli' => 250000,
                    'harga_promo' => 220000,
                    'berat_gram' => 300,
                    'is_unlimited' => false,
                    'sisa_quantity' => 20,
                ]],
            ]],
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'event_id' => $event->id,
            'nama_produk' => 'Kemeja Event Terjadwal',
            'status_katalog' => 'aktif',
        ]);

        // 2. Produk General (tanggal PO otomatis NULL)
        $this->actingAs($admin)->post('/admin/products', [
            'event_id' => null,
            'categories' => [$category->id],
            'nama_produk' => 'Kemeja General Unlimited',
            'narasi' => 'Deskripsi produk general.',
            'isi_paket' => '1 pcs kemeja',
            'tagline' => 'Tersedia kapan saja',
            'estimasi_produksi' => '10 hari kerja',
            'is_po_open' => true,
            'status_katalog' => 'aktif',
            'variants' => [[
                'nama_varian' => 'Hitam',
                'details' => [[
                    'spesifikasi' => 'Ukuran M',
                    'harga_asli' => 200000,
                    'harga_promo' => null,
                    'berat_gram' => 250,
                    'is_unlimited' => true,
                    'sisa_quantity' => null,
                ]],
            ]],
        ])->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseHas('products', [
            'event_id' => null,
            'nama_produk' => 'Kemeja General Unlimited',
            'tanggal_buka_po' => null,
            'tanggal_tutup_po' => null,
        ]);
    }

    public function test_admin_cannot_set_po_close_date_after_event_end_date(): void
    {
        $admin = $this->createUser('admin');
        $category = $this->createCategory();
        $event = $this->createEvent([
            'tanggal_mulai' => '2027-01-01 00:00:00',
            'tanggal_berakhir' => '2027-01-10 23:59:00',
        ]);

        $response = $this->actingAs($admin)->post('/admin/products', [
            'event_id' => $event->id,
            'categories' => [$category->id],
            'nama_produk' => 'Kemeja Invalid Tanggal',
            'narasi' => 'Deskripsi produk.',
            'isi_paket' => '1 pcs kemeja',
            'tagline' => 'Test',
            'estimasi_produksi' => '14 hari kerja',
            'ikuti_jadwal_event' => false,
            'tanggal_buka_po' => '2027-01-02 09:00:00',
            'tanggal_tutup_po' => '2027-01-15 23:59:00',
            'is_po_open' => true,
            'status_katalog' => 'aktif',
            'variants' => [[
                'nama_varian' => 'Hitam',
                'details' => [[
                    'spesifikasi' => 'Ukuran M',
                    'harga_asli' => 200000,
                    'berat_gram' => 300,
                    'is_unlimited' => false,
                    'sisa_quantity' => 5,
                ]],
            ]],
        ]);

        $response->assertSessionHasErrors('tanggal_tutup_po');
    }

    public function test_admin_cannot_set_discount_price_gte_normal_price(): void
    {
        $admin = $this->createUser('admin');
        $category = $this->createCategory();

        $response = $this->actingAs($admin)->post('/admin/products', [
            'categories' => [$category->id],
            'nama_produk' => 'Kemeja Harga Promo Invalid',
            'narasi' => 'Deskripsi produk.',
            'isi_paket' => '1 pcs kemeja',
            'tagline' => 'Test',
            'estimasi_produksi' => '14 hari kerja',
            'is_po_open' => true,
            'status_katalog' => 'aktif',
            'variants' => [[
                'nama_varian' => 'Hitam',
                'details' => [[
                    'spesifikasi' => 'Ukuran L',
                    'harga_asli' => 200000,
                    'harga_promo' => 200000,
                    'berat_gram' => 300,
                    'is_unlimited' => false,
                    'sisa_quantity' => 10,
                ]],
            ]],
        ]);

        $response->assertSessionHasErrors('variants.0.details.0.harga_promo');
    }

    public function test_admin_can_update_product_quantities_with_concurrency_guard(): void
    {
        $admin = $this->createUser('admin');
        [$product,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 3,
        ]);

        // Ditolak jika terpakai_awal sudah berubah / tidak cocok
        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/quantities", [
                'details' => [
                    $detail->id => [
                        'is_unlimited' => false,
                        'sisa_quantity' => 5,
                        'terpakai_awal' => 1,
                    ],
                ],
            ])
            ->assertSessionHasErrors("details.{$detail->id}.sisa_quantity");

        // Berhasil jika terpakai_awal cocok (quantity baru = 3 + 5 = 8)
        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/quantities", [
                'details' => [
                    $detail->id => [
                        'is_unlimited' => false,
                        'sisa_quantity' => 5,
                        'terpakai_awal' => 3,
                    ],
                ],
            ])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity' => 8,
            'quantity_terpakai' => 3,
        ]);
    }

    public function test_archived_or_soft_deleted_product_is_hidden_from_public_endpoints(): void
    {
        $admin = $this->createUser('admin');
        [$archivedProduct, $archivedVariant] = $this->createProductBundle([
            'nama_produk' => 'Kemeja Arsip',
        ]);
        [$deletedProduct] = $this->createProductBundle([
            'nama_produk' => 'Kemeja Dihapus',
        ]);

        $this->actingAs($admin)->patch("/admin/products/{$archivedProduct->id}/archive")->assertRedirect();
        $this->actingAs($admin)->delete("/admin/products/{$deletedProduct->id}")->assertRedirect();

        $this->assertSoftDeleted('products', ['id' => $deletedProduct->id]);
        $this->assertDatabaseHas('products', [
            'id' => $archivedProduct->id,
            'status_katalog' => 'diarsipkan',
        ]);

        $this->getJson("/api/products/{$archivedProduct->id}/variants/{$archivedVariant->id}")
            ->assertNotFound();
        $this->get("/products/{$deletedProduct->id}")->assertNotFound();
    }

    public function test_guest_can_view_home_and_product_detail(): void
    {
        $event = $this->createEvent(['nama_event' => 'Pop-Up Store Bali']);
        [$product] = $this->createProductBundle([
            'event_id' => $event->id,
            'nama_produk' => 'Kemeja Bali Edition',
        ]);

        config(['app.frontend_url' => '']);

        $this->get('/')->assertOk();
        $this->get("/products/{$product->id}")->assertOk()->assertSee('Kemeja Bali Edition');
    }

    public function test_variant_api_omits_raw_quantity_columns(): void
    {
        [$product, $variant] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 3,
        ]);

        $this->getJson("/api/products/{$product->id}/variants/{$variant->id}")
            ->assertOk()
            ->assertJsonMissingPath('details.0.quantity')
            ->assertJsonMissingPath('details.0.quantity_terpakai')
            ->assertJsonMissingPath('details.0.sisa_qty')
            ->assertJsonPath('details.0.is_available', true);
    }

    public function test_admin_cannot_delete_event_with_active_order(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $detail] = $this->createProductBundle(['event_id' => $event->id]);

        $this->createOrderWithItem($customer, $detail, 1, [
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->delete("/admin/events/{$event->id}")
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('error');

        $this->assertNotSoftDeleted('events', ['id' => $event->id]);
    }

    public function test_admin_can_toggle_archive_product(): void
    {
        $admin = $this->createUser('admin');
        [$product] = $this->createProductBundle(['status_katalog' => 'aktif']);

        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/archive")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status_katalog' => 'diarsipkan',
        ]);

        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/archive")
            ->assertRedirect();

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'status_katalog' => 'aktif',
        ]);
    }

    public function test_admin_can_set_quantity_to_zero_and_unlimited(): void
    {
        $admin = $this->createUser('admin');
        [$product,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 2,
        ]);

        // 1. Set sisa ke 0 -> total DB harus = terpakai (2 + 0 = 2)
        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/quantities", [
                'details' => [
                    $detail->id => [
                        'is_unlimited' => 0,
                        'sisa_quantity' => 0,
                        'terpakai_awal' => 2,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity' => 2,
        ]);

        // 2. Set Tanpa Batas -> quantity menjadi NULL
        $this->actingAs($admin)
            ->patch("/admin/products/{$product->id}/quantities", [
                'details' => [
                    $detail->id => [
                        'is_unlimited' => 1,
                        'sisa_quantity' => null,
                        'terpakai_awal' => 2,
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity' => null,
        ]);
    }
}
