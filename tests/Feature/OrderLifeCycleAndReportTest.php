<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KamakuTestData;
use Tests\TestCase;

class OrderLifecycleAndReportTest extends TestCase
{
    use KamakuTestData;
    use RefreshDatabase;

    public function test_admin_can_progress_ots_order_step_by_step_with_audit_log(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $detail] = $this->createProductBundle(['event_id' => $event->id]);

        $order = $this->createOrderWithItem($customer, $detail, 1, [
            'metode_pemenuhan' => 'ots_event',
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}", ['order_status' => 'siap_diambil'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}", ['order_status' => 'selesai'])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'selesai',
        ]);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'changed_by' => $admin->id,
            'status_lama' => 'diproduksi',
            'status_baru' => 'siap_diambil',
        ]);
        $this->assertDatabaseHas('order_status_logs', [
            'order_id' => $order->id,
            'changed_by' => $admin->id,
            'status_lama' => 'siap_diambil',
            'status_baru' => 'selesai',
        ]);
    }

    public function test_expedition_shipping_requires_tracking_number(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle();

        $order = $this->createOrderWithItem($customer, $detail, 1, [
            'metode_pemenuhan' => 'ekspedisi',
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}", [
                'order_status' => 'dikirim',
                'kurir' => 'JNE',
                'nomor_resi' => '',
            ])
            ->assertSessionHasErrors('nomor_resi');

        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}", [
                'order_status' => 'dikirim',
                'kurir' => 'JNE',
                'nomor_resi' => 'JNE1234567890',
            ])
            ->assertRedirect(route('admin.orders.show', $order));

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'dikirim',
            'kurir' => 'JNE',
            'nomor_resi' => 'JNE1234567890',
        ]);
    }

    public function test_admin_cannot_skip_stages_or_mix_ots_and_expedition_statuses(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $ekspDetail] = $this->createProductBundle();
        [,, $otsDetail] = $this->createProductBundle(['event_id' => $event->id]);

        $ekspOrder = $this->createOrderWithItem($customer, $ekspDetail, 1, [
            'metode_pemenuhan' => 'ekspedisi',
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
        ]);
        $otsOrder = $this->createOrderWithItem($customer, $otsDetail, 1, [
            'metode_pemenuhan' => 'ots_event',
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
        ]);

        // Ekspedisi tidak boleh loncat ke selesai atau ke siap_diambil
        $this->actingAs($admin)
            ->patch("/admin/orders/{$ekspOrder->id}", ['order_status' => 'selesai'])
            ->assertSessionHasErrors('order_status');
        $this->actingAs($admin)
            ->patch("/admin/orders/{$ekspOrder->id}", ['order_status' => 'siap_diambil'])
            ->assertSessionHasErrors('order_status');

        // OTS tidak boleh pindah ke dikirim
        $this->actingAs($admin)
            ->patch("/admin/orders/{$otsOrder->id}", [
                'order_status' => 'dikirim',
                'nomor_resi' => 'JNE999',
            ])
            ->assertSessionHasErrors('order_status');
    }

    public function test_admin_and_owner_can_access_reports_and_exports_with_proper_rbac(): void
    {
        $admin = $this->createUser('admin');
        $owner = $this->createUser('owner');
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle();
        $order = $this->createOrderWithItem($customer, $detail, 1, [
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ]);

        // Admin boleh tab production, ditolak di tab sales (403)
        $this->actingAs($admin)->get('/admin/reports?tab=production')->assertOk();
        $this->actingAs($admin)->get('/admin/reports/export?tab=production')->assertOk();
        $this->actingAs($admin)->get('/admin/reports?tab=sales')->assertForbidden();
        $this->actingAs($admin)->get('/admin/reports/export?tab=sales')->assertForbidden();

        // Owner boleh tab sales + detail order read-only, ditolak ubah order (403)
        $this->actingAs($owner)->get('/owner/reports?tab=sales')->assertOk();
        $this->actingAs($owner)->get('/owner/reports/export?tab=sales')->assertOk();
        $this->actingAs($owner)->get("/owner/orders/{$order->id}")->assertOk();
        $this->actingAs($owner)->patch("/admin/orders/{$order->id}", [
            'order_status' => 'dikirim',
            'nomor_resi' => 'RESI1',
        ])->assertForbidden();
    }

    public function test_ots_order_cannot_jump_from_diproduksi_to_selesai(): void
    {
        $admin = $this->createUser('admin');
        $customer = $this->createUser('customer');
        $event = $this->createEvent();
        [,, $detail] = $this->createProductBundle(['event_id' => $event->id]);

        $order = $this->createOrderWithItem($customer, $detail, 1, [
            'metode_pemenuhan' => 'ots_event',
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ]);

        $this->actingAs($admin)
            ->patch("/admin/orders/{$order->id}", ['order_status' => 'selesai'])
            ->assertSessionHasErrors('order_status');
    }

    public function test_owner_sales_report_filters_settlement_and_exports_xlsx(): void
    {
        $owner = $this->createUser('owner');
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle();

        $this->createOrderWithItem($customer, $detail, 1, [
            'kode_pesanan' => 'KMK-SETTLED-T24',
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ]);
        $this->createOrderWithItem($customer, $detail, 1, [
            'kode_pesanan' => 'KMK-PENDING-T24',
            'payment_status' => 'pending',
            'order_status' => 'menunggu_pembayaran',
        ]);

        $this->actingAs($owner)
            ->get('/owner/reports?tab=sales&payment_status=settlement')
            ->assertOk()
            ->assertSee('KMK-SETTLED-T24')
            ->assertDontSee('KMK-PENDING-T24');

        $export = $this->actingAs($owner)
            ->get('/owner/reports/export?tab=sales&payment_status=settlement')
            ->assertOk();

        $this->assertStringContainsString(
            'spreadsheetml',
            (string) $export->headers->get('Content-Type')
        );
    }
}
