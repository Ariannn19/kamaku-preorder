<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantDetail;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class EventReportV2Test extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(string $role): User
    {
        return User::factory()->create([
            'role' => $role,
            'email' => $role.'-'.Str::random(6).'@example.test',
        ]);
    }

    private function seedScenario(): array
    {
        $owner = $this->makeUser('owner');
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');

        $category = Category::create([
            'nama_kategori' => 'Kategori Uji T19 '.Str::random(4),
            'slug' => 'kategori-uji-t19-'.Str::lower(Str::random(6)),
        ]);

        $archivedEvent = Event::create([
            'nama_event' => 'Event Arsip Uji',
            'tanggal_mulai' => now()->subDays(10),
            'tanggal_berakhir' => now()->subDays(5),
            'lokasi_booth_ots' => 'Booth Z-99',
            'is_po_open' => false,
        ]);

        $baseProduct = Product::withTrashed()->firstOrFail();
        $product = $baseProduct->replicate();
        $product->nama_produk = 'Produk Uji T19';
        $product->event_id = $archivedEvent->id;
        $product->deleted_at = null;
        $product->save();
        $product->categories()->sync([$category->id]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'nama_varian' => 'Indigo Uji',
            'foto_varian' => ProductVariant::value('foto_varian'),
            'is_active' => false,
        ]);

        $detail = ProductVariantDetail::create([
            'product_variant_id' => $variant->id,
            'spesifikasi' => 'XL',
            'harga_asli' => 120000,
            'harga_promo' => 100000,
            'berat_gram' => 300,
            'quantity' => 20,
            'quantity_terpakai' => 2,
            'is_active' => false,
        ]);

        $paidOrder = Order::create([
            'kode_pesanan' => 'KMK-T19-'.Str::upper(Str::random(6)),
            'user_id' => $customer->id,
            'event_id' => $archivedEvent->id,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Budi Uji',
            'snapshot_no_telepon' => '081234567890',
            'snapshot_alamat_lengkap' => 'Jl. Uji No. 10',
            'snapshot_kode_pos' => '40132',
            'total_berat_gram' => 600,
            'kurir' => 'jne',
            'layanan_kurir' => 'REG',
            'estimasi_pengiriman' => '2-3 hari',
            'nomor_resi' => '00123456789012345',
            'subtotal' => 200000,
            'ongkos_kirim' => 15000,
            'biaya_admin_midtrans' => 4440,
            'total_bayar' => 219440,
            'payment_status' => 'settlement',
            'metode_pembayaran' => 'bank_transfer',
            'paid_at' => now(),
            'order_status' => 'diproduksi',
        ]);

        OrderItem::create([
            'order_id' => $paidOrder->id,
            'product_id' => $product->id,
            'product_variant_detail_id' => $detail->id,
            'snapshot_nama_produk' => 'Produk Uji T19',
            'snapshot_varian' => 'Indigo Uji',
            'snapshot_spesifikasi' => 'XL',
            'snapshot_harga_asli' => 120000,
            'snapshot_harga_satuan' => 100000,
            'snapshot_berat_gram' => 300,
            'qty' => 2,
            'subtotal_item' => 200000,
        ]);

        $deniedOrder = Order::create([
            'kode_pesanan' => 'KMK-DENY-'.Str::upper(Str::random(5)),
            'user_id' => $customer->id,
            'event_id' => null,
            'metode_pemenuhan' => 'ekspedisi',
            'snapshot_nama_penerima' => 'Ani Ditolak',
            'snapshot_no_telepon' => '089876543210',
            'subtotal' => 50000,
            'ongkos_kirim' => 0,
            'biaya_admin_midtrans' => 0,
            'total_bayar' => 50000,
            'payment_status' => 'deny',
            'order_status' => 'dibatalkan',
        ]);

        $product->delete();
        $archivedEvent->delete();

        return compact('owner', 'admin', 'category', 'archivedEvent', 'paidOrder', 'deniedOrder');
    }

    public function test_dashboard_owner_dan_laporan_menangani_v2_biaya_admin_dan_arsip(): void
    {
        $data = $this->seedScenario();

        $this->actingAs($data['owner'])
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Omzet (Penjualan Produk)')
            ->assertSee('Biaya Admin Pembayaran')
            ->assertSee('Event Arsip Uji')
            ->assertSee('Diarsipkan');

        $this->actingAs($data['owner'])
            ->get(route('owner.reports', [
                'tab' => 'sales',
                'event_id' => $data['archivedEvent']->id,
                'category_id' => $data['category']->id,
                'payment_status' => 'settlement',
            ]))
            ->assertOk()
            ->assertSee($data['paidOrder']->kode_pesanan)
            ->assertSee('4.440')
            ->assertSee('Event Arsip Uji (Diarsipkan)');

        $this->actingAs($data['owner'])
            ->get(route('owner.reports', [
                'tab' => 'sales',
                'payment_status' => 'deny',
            ]))
            ->assertOk()
            ->assertSee($data['deniedOrder']->kode_pesanan)
            ->assertSee('Ditolak');

        $this->actingAs($data['owner'])
            ->get(route('owner.reports', [
                'tab' => 'production',
                'event_id' => $data['archivedEvent']->id,
            ]))
            ->assertOk()
            ->assertSee('Indigo Uji')
            ->assertSee('XL')
            ->assertSee('200.000');

        $this->actingAs($data['owner'])
            ->get(route('owner.orders.show', $data['paidOrder']))
            ->assertOk()
            ->assertSee('Indigo Uji')
            ->assertSee('XL')
            ->assertSee('100.000')
            ->assertSee('4.440')
            ->assertSee('219.440');
    }

    public function test_otorisasi_admin_laporan_dan_ekspor_xlsx(): void
    {
        $data = $this->seedScenario();

        $this->actingAs($data['admin'])
            ->get(route('admin.reports.index', ['tab' => 'sales']))
            ->assertForbidden();

        $this->actingAs($data['admin'])
            ->get(route('admin.reports.export', ['tab' => 'sales']))
            ->assertForbidden();

        $this->actingAs($data['admin'])
            ->get(route('admin.reports.index', ['tab' => 'production', 'event_id' => $data['archivedEvent']->id]))
            ->assertOk()
            ->assertSee('Indigo Uji')
            ->assertSee('200.000');

        $salesResp = $this->actingAs($data['owner'])
            ->get(route('owner.reports.export', ['tab' => 'sales', 'event_id' => $data['archivedEvent']->id]));
        $salesResp->assertOk();
        $this->assertStringContainsString('spreadsheetml.sheet', (string) $salesResp->headers->get('content-type'));

        $tmpSales = tempnam(sys_get_temp_dir(), 't19_').'.xlsx';
        file_put_contents($tmpSales, $salesResp->streamedContent());
        $salesSheet = IOFactory::load($tmpSales)->getActiveSheet();
        @unlink($tmpSales);

        $this->assertSame($data['paidOrder']->kode_pesanan, $salesSheet->getCell('B6')->getValue());
        $this->assertSame(200000, (int) $salesSheet->getCell('L6')->getValue());
        $this->assertSame(4440, (int) $salesSheet->getCell('N6')->getValue());
        $this->assertSame('=SUM(L6:L6)', $salesSheet->getCell('L7')->getValue());

        $fulfillmentResp = $this->actingAs($data['admin'])
            ->get(route('admin.reports.export', ['tab' => 'fulfillment', 'event_id' => $data['archivedEvent']->id]));
        $fulfillmentResp->assertOk();

        $tmpFulfill = tempnam(sys_get_temp_dir(), 't19_').'.xlsx';
        file_put_contents($tmpFulfill, $fulfillmentResp->streamedContent());
        $fulfillSheet = IOFactory::load($tmpFulfill)->getActiveSheet();
        @unlink($tmpFulfill);

        $this->assertSame('081234567890', $fulfillSheet->getCell('G6')->getValue());
        $this->assertSame('00123456789012345', $fulfillSheet->getCell('M6')->getValue());

        $emptyResp = $this->actingAs($data['admin'])
            ->get(route('admin.reports.export', ['tab' => 'production', 'q' => 'KODE-TIDAK-ADA-XYZ']));
        $emptyResp->assertOk();

        $tmpEmpty = tempnam(sys_get_temp_dir(), 't19_').'.xlsx';
        file_put_contents($tmpEmpty, $emptyResp->streamedContent());
        $emptySheet = IOFactory::load($tmpEmpty)->getActiveSheet();
        @unlink($tmpEmpty);

        $this->assertSame('Tidak ada data yang sesuai filter.', $emptySheet->getCell('A6')->getValue());
    }

    public function test_event_is_po_open_dan_pengaman_arsip_pesanan_aktif(): void
    {
        $admin = $this->makeUser('admin');
        $customer = $this->makeUser('customer');

        $this->actingAs($admin)
            ->post(route('admin.events.store'), [
                'nama_event' => 'Event Uji Toggle',
                'tanggal_mulai' => '2026-12-20T09:00',
                'tanggal_berakhir' => '2026-12-22T21:00',
                'lokasi_booth_ots' => 'Hall B-01',
                'is_po_open' => '0',
            ])
            ->assertRedirect(route('admin.events.index'));

        $event = Event::where('nama_event', 'Event Uji Toggle')->firstOrFail();
        $this->assertFalse($event->is_po_open);
        $this->assertSame('09:00', $event->tanggal_mulai->format('H:i'));
        $this->assertSame('21:00', $event->tanggal_berakhir->format('H:i'));

        Order::create([
            'kode_pesanan' => 'KMK-ACT-'.Str::upper(Str::random(5)),
            'user_id' => $customer->id,
            'event_id' => $event->id,
            'metode_pemenuhan' => 'ots_event',
            'snapshot_nama_penerima' => 'Pelanggan Aktif',
            'snapshot_no_telepon' => '081111111111',
            'subtotal' => 100000,
            'ongkos_kirim' => 0,
            'biaya_admin_midtrans' => 0,
            'total_bayar' => 100000,
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.events.destroy', $event))
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('error');

        $this->assertFalse($event->fresh()->trashed());

        $event->orders()->update(['order_status' => 'selesai']);

        $this->actingAs($admin)
            ->delete(route('admin.events.destroy', $event))
            ->assertRedirect(route('admin.events.index'))
            ->assertSessionHas('success');

        $this->assertTrue($event->fresh()->trashed());
    }
}
