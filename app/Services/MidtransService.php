<?php

namespace App\Services;

use App\Models\Order;
use Midtrans\Config;
use Midtrans\Snap;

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
                'price'    => (int) round($item->harga_satuan ?? ($item->subtotal / max(1, $item->qty))),
                'quantity' => (int) ($item->qty ?? $item->jumlah ?? 1),
                'name'     => mb_substr($item->nama_produk ?? 'Produk KamaKu', 0, 50),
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

        // Selisih biaya tambahan / adding charge Midtrans jika total_bayar > subtotal + ongkir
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
        ];

        $snapToken = Snap::getSnapToken($params);

        $order->update([
            'snap_token'         => $snapToken,
            'payment_expired_at' => now()->addHour(),
        ]);

        return $snapToken;
    }
}