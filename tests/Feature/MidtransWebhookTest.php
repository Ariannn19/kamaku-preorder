<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\KamakuTestData;
use Tests\TestCase;

class MidtransWebhookTest extends TestCase
{
    use KamakuTestData;
    use RefreshDatabase;

    private string $serverKey = 'SB-Mid-server-test-key-kamaku';

    protected function setUp(): void
    {
        parent::setUp();

        config(['midtrans.server_key' => $this->serverKey]);
    }

    private function webhookPayload(Order $order, string $status, string $statusCode = '200', ?string $signatureOverride = null): array
    {
        $grossAmount = number_format((int) $order->total_bayar, 2, '.', '');
        $signature = $signatureOverride ?? hash('sha512', $order->kode_pesanan.$statusCode.$grossAmount.$this->serverKey);

        return [
            'order_id' => $order->kode_pesanan,
            'status_code' => $statusCode,
            'gross_amount' => $grossAmount,
            'transaction_status' => $status,
            'transaction_id' => 'MID-TRX-'.$order->id,
            'fraud_status' => 'accept',
            'signature_key' => $signature,
        ];
    }

    public function test_webhook_rejects_invalid_signature(): void
    {
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle();
        $order = $this->createOrderWithItem($customer, $detail, 1);

        $payload = $this->webhookPayload($order, 'settlement', '200', 'invalid-signature');

        $this->postJson('/midtrans/notification', $payload)->assertForbidden();
        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'pending',
            'order_status' => 'menunggu_pembayaran',
        ]);
    }

    public function test_webhook_rejects_gross_amount_mismatch(): void
    {
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle();
        $order = $this->createOrderWithItem($customer, $detail, 1);

        $wrongAmount = '1000.00';
        $sig = hash('sha512', $order->kode_pesanan.'200'.$wrongAmount.$this->serverKey);

        $this->postJson('/midtrans/notification', [
            'order_id' => $order->kode_pesanan,
            'status_code' => '200',
            'gross_amount' => $wrongAmount,
            'transaction_status' => 'settlement',
            'signature_key' => $sig,
        ])->assertStatus(422);
    }

    public function test_settlement_webhook_updates_order_to_diproduksi_and_is_idempotent(): void
    {
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);
        $order = $this->createOrderWithItem($customer, $detail, 2, [], true);

        $payload = $this->webhookPayload($order, 'settlement', '200');

        $this->postJson('/midtrans/notification', $payload)->assertOk();
        $this->postJson('/midtrans/notification', $payload)->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
        ]);
        $this->assertNotNull($order->fresh()->paid_at);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 2,
        ]);
    }

    public function test_expire_and_cancel_webhooks_release_quota_only_once(): void
    {
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);
        $order = $this->createOrderWithItem($customer, $detail, 2, [], true);

        $this->postJson('/midtrans/notification', $this->webhookPayload($order, 'expire', '202'))->assertOk();
        $this->postJson('/midtrans/notification', $this->webhookPayload($order, 'expire', '202'))->assertOk();
        $this->postJson('/midtrans/notification', $this->webhookPayload($order, 'cancel', '200'))->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'order_status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 0,
        ]);
    }

    public function test_late_expire_webhook_does_not_override_settled_order(): void
    {
        $customer = $this->createUser('customer');
        [,, $detail] = $this->createProductBundle([], [
            'quantity' => 10,
            'quantity_terpakai' => 0,
        ]);
        $order = $this->createOrderWithItem($customer, $detail, 2, [
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
            'paid_at' => now(),
        ], true);

        $this->postJson('/midtrans/notification', $this->webhookPayload($order, 'expire', '202'))->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'payment_status' => 'settlement',
            'order_status' => 'diproduksi',
        ]);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detail->id,
            'quantity_terpakai' => 2,
        ]);
    }

    public function test_midtrans_deny_and_capture_deny_webhooks_release_quota_once(): void
    {
        $serverKey = 'SB-Mid-server-test-key-kamaku';
        config(['midtrans.server_key' => $serverKey]);

        $customer = $this->createUser('customer');
        [,, $detailA] = $this->createProductBundle([], ['quantity' => 5, 'quantity_terpakai' => 0]);
        [,, $detailB] = $this->createProductBundle([], ['quantity' => 5, 'quantity_terpakai' => 0]);

        $orderA = $this->createOrderWithItem($customer, $detailA, 2, [], true);
        $orderB = $this->createOrderWithItem($customer, $detailB, 1, [], true);

        $makePayload = function (Order $order, string $txStatus, string $statusCode, ?string $fraud = null) use ($serverKey): array {
            $gross = number_format((int) $order->total_bayar, 2, '.', '');

            return array_filter([
                'order_id' => $order->kode_pesanan,
                'status_code' => $statusCode,
                'gross_amount' => $gross,
                'transaction_status' => $txStatus,
                'fraud_status' => $fraud,
                'transaction_id' => 'MID-DENY-'.$order->id,
                'signature_key' => hash('sha512', $order->kode_pesanan.$statusCode.$gross.$serverKey),
            ], fn ($v) => $v !== null);
        };

        // deny langsung (panggil 2x untuk cek idempotensi)
        $payloadA = $makePayload($orderA, 'deny', '202');
        $this->postJson('/midtrans/notification', $payloadA)->assertOk();
        $this->postJson('/midtrans/notification', $payloadA)->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $orderA->id,
            'payment_status' => 'deny',
            'order_status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detailA->id,
            'quantity_terpakai' => 0,
        ]);

        // capture + fraud_status=deny
        $this->postJson('/midtrans/notification', $makePayload($orderB, 'capture', '200', 'deny'))
            ->assertOk();

        $this->assertDatabaseHas('orders', [
            'id' => $orderB->id,
            'payment_status' => 'deny',
            'order_status' => 'dibatalkan',
        ]);
        $this->assertDatabaseHas('product_variant_details', [
            'id' => $detailB->id,
            'quantity_terpakai' => 0,
        ]);
    }
}
