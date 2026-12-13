<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    public function createSnapToken(Order $order): string
    {
        $order->loadMissing(['user', 'items']);

        $itemDetails = [];

        foreach ($order->items as $item) {
            $itemDetails[] = [
                'id'       => 'ITEM-' . $item->id,
                'price'    => (int) round($item->harga_satuan ?? ($item->subtotal_item / max(1, $item->qty))),
                'quantity' => (int) ($item->qty ?? 1),
                'name'     => mb_substr($item->snapshot_nama_produk ?? 'Produk KamaKu', 0, 50),
            ];
        }

        if ((float) $order->ongkos_kirim > 0) {
            $itemDetails[] = [
                'id'       => 'ONGKIR',
                'price'    => (int) round($order->ongkos_kirim),
                'quantity' => 1,
                'name'     => 'Ongkos Kirim (' . ($order->kurir ?? 'Ekspedisi') . ')',
            ];
        }

        $selisihBiaya = (int) round($order->total_bayar) - collect($itemDetails)->sum(fn ($i) => $i['price'] * $i['quantity']);
        if ($selisihBiaya > 0) {
            $itemDetails[] = [
                'id'       => 'ADMIN-FEE',
                'price'    => $selisihBiaya,
                'quantity' => 1,
                'name'     => 'Biaya Layanan Pembayaran',
            ];
        }

        $params = [
            'transaction_details' => [
                'order_id'     => $order->kode_pesanan,
                'gross_amount' => (int) round($order->total_bayar),
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $order->snapshot_nama_penerima ?? $order->user->name,
                'email'      => $order->user->email,
                'phone'      => $order->snapshot_no_telepon ?? '',
            ],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit'       => 'minutes',
                'duration'   => 60,
            ],
            'callbacks' => [
                'finish' => route('customer.orders.index'),
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        $order->update([
            'snap_token'         => $snapToken,
            'payment_expired_at' => now()->addHour(),
        ]);

        return $snapToken;
    }

    /**
     * Sinkronisasi status transaksi langsung dari Midtrans Status API (berguna saat pengujian localhost).
     */
    public function syncTransactionStatus(Order $order): Order
    {
        if ($order->payment_status === 'settlement' || ! config('midtrans.server_key')) {
            return $order;
        }

        $statusResponse = (object) Transaction::status($order->kode_pesanan);
        $transactionStatus = $statusResponse->transaction_status ?? null;
        $fraudStatus = $statusResponse->fraud_status ?? null;

        DB::transaction(function () use ($order, $transactionStatus, $fraudStatus): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder || $lockedOrder->payment_status === 'settlement') {
                return;
            }

            if ($transactionStatus === 'settlement' || ($transactionStatus === 'capture' && $fraudStatus === 'accept')) {
                $lockedOrder->update([
                    'payment_status' => 'settlement',
                    'order_status'   => 'diproduksi',
                ]);
            } elseif ($transactionStatus === 'expire') {
                $lockedOrder->update([
                    'payment_status' => 'expire',
                    'order_status'   => 'dibatalkan',
                ]);
            } elseif (in_array($transactionStatus, ['cancel', 'deny'], true)) {
                $lockedOrder->update([
                    'payment_status' => 'cancel',
                    'order_status'   => 'dibatalkan',
                ]);
            }
        });

        return $order->fresh();
    }
}