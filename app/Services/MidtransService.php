<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ProductVariantDetail;
use Illuminate\Support\Facades\DB;
use Midtrans\Config;
use Midtrans\Snap;
use Midtrans\Transaction;
use RuntimeException;

class MidtransService
{
    public function __construct()
    {
        Config::$serverKey = config('midtrans.server_key');
        Config::$isProduction = (bool) config('midtrans.is_production', false);
        Config::$isSanitized = (bool) config('midtrans.is_sanitized', true);
        Config::$is3ds = (bool) config('midtrans.is_3ds', true);
    }

    /**
     * Hitung biaya admin pembayaran (adding charge) dari subtotal + ongkos kirim.
     */
    public static function calculateAdminFee(int $baseAmount): int
    {
        if ($baseAmount <= 0) {
            return 0;
        }

        $flat = max(0, (int) config('midtrans.admin_fee_flat', 0));
        $percent = max(0.0, (float) config('midtrans.admin_fee_percent', 0));
        $percentFee = $percent > 0 ? (int) ceil($baseAmount * ($percent / 100)) : 0;

        return $flat + $percentFee;
    }

    public function createSnapToken(Order $order): string
    {
        $order->loadMissing(['user', 'items']);

        $itemDetails = [];

        foreach ($order->items as $item) {
            $qty = max(1, (int) ($item->qty ?? 1));
            $price = (int) ($item->snapshot_harga_satuan ?? round((int) $item->subtotal_item / $qty));
            $labelParts = array_filter([
                $item->snapshot_nama_produk ?? 'Produk KamaKu',
                $item->snapshot_varian ?? null,
                $item->snapshot_spesifikasi ?? null,
            ]);

            $itemDetails[] = [
                'id' => 'ITEM-'.$item->id,
                'price' => $price,
                'quantity' => $qty,
                'name' => mb_substr(implode(' - ', $labelParts), 0, 50),
            ];
        }

        $ongkir = (int) $order->ongkos_kirim;
        if ($ongkir > 0) {
            $namaKurir = trim(($order->kurir ?? 'Ekspedisi').' '.($order->layanan_kurir ?? ''));
            $itemDetails[] = [
                'id' => 'ONGKIR',
                'price' => $ongkir,
                'quantity' => 1,
                'name' => mb_substr("Ongkos Kirim ({$namaKurir})", 0, 50),
            ];
        }

        $biayaAdmin = (int) $order->biaya_admin_midtrans;
        if ($biayaAdmin > 0) {
            $itemDetails[] = [
                'id' => 'ADMIN-FEE',
                'price' => $biayaAdmin,
                'quantity' => 1,
                'name' => 'Biaya Layanan Pembayaran',
            ];
        }

        $grossAmount = (int) $order->total_bayar;
        $sumItems = (int) collect($itemDetails)->sum(fn (array $i): int => $i['price'] * $i['quantity']);
        $selisih = $grossAmount - $sumItems;

        // Kompatibilitas mundur jika ada pesanan lama dengan selisih sebelum kolom biaya_admin_midtrans diisi
        if ($selisih > 0 && $biayaAdmin === 0) {
            $itemDetails[] = [
                'id' => 'ADMIN-FEE',
                'price' => $selisih,
                'quantity' => 1,
                'name' => 'Biaya Layanan Pembayaran',
            ];
        } elseif ($selisih !== 0) {
            throw new RuntimeException('Total bayar pesanan tidak sesuai dengan rincian item pembayaran.');
        }

        $now = now();
        $expiredAt = $now->copy()->addHour();

        $params = [
            'transaction_details' => [
                'order_id' => $order->kode_pesanan,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $itemDetails,
            'customer_details' => [
                'first_name' => $order->snapshot_nama_penerima ?? $order->user->name,
                'email' => $order->user->email,
                'phone' => $order->snapshot_no_telepon ?? '',
            ],
            'expiry' => [
                'start_time' => $now->format('Y-m-d H:i:s O'),
                'unit' => 'minutes',
                'duration' => 60,
            ],
            'callbacks' => [
                'finish' => route('customer.orders.index'),
            ],
        ];

        $snapToken = Snap::getSnapToken($params);

        $order->update([
            'snap_token' => $snapToken,
            'payment_expired_at' => $expiredAt,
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

        return $this->applyTransactionUpdate(
            $order,
            (string) ($statusResponse->transaction_status ?? ''),
            isset($statusResponse->fraud_status) ? (string) $statusResponse->fraud_status : null,
            isset($statusResponse->transaction_id) ? (string) $statusResponse->transaction_id : null,
            isset($statusResponse->payment_type) ? (string) $statusResponse->payment_type : null,
        );
    }

    /**
     * Terapkan perubahan status dari webhook / Status API secara idempotent dengan lock baris pesanan.
     */
    public function applyTransactionUpdate(
        Order $order,
        string $transactionStatus,
        ?string $fraudStatus = null,
        ?string $transactionId = null,
        ?string $paymentType = null,
    ): Order {
        $transactionStatus = strtolower(trim($transactionStatus));
        $fraudStatus = $fraudStatus !== null ? strtolower(trim($fraudStatus)) : null;

        $metadata = [];
        if ($transactionId !== null && trim($transactionId) !== '') {
            $metadata['midtrans_transaction_id'] = mb_substr(trim($transactionId), 0, 100);
        }
        if ($paymentType !== null && trim($paymentType) !== '') {
            $metadata['metode_pembayaran'] = mb_substr(trim($paymentType), 0, 50);
        }

        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
        $isExpired = $transactionStatus === 'expire';
        $isCancelled = in_array($transactionStatus, ['cancel', 'deny'], true)
            || ($transactionStatus === 'capture' && $fraudStatus === 'deny');
        $isPending = $transactionStatus === 'pending'
            || ($transactionStatus === 'capture' && $fraudStatus === 'challenge');

        DB::transaction(function () use ($order, $metadata, $isPaid, $isExpired, $isCancelled, $isPending): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder) {
                return;
            }

            // Sudah lunas: jangan pernah downgrade status, hanya lengkapi metadata bila masih kosong
            if ($lockedOrder->payment_status === 'settlement') {
                $backfill = array_filter([
                    'midtrans_transaction_id' => $lockedOrder->midtrans_transaction_id ? null : ($metadata['midtrans_transaction_id'] ?? null),
                    'metode_pembayaran' => $lockedOrder->metode_pembayaran ? null : ($metadata['metode_pembayaran'] ?? null),
                ], fn ($val) => $val !== null);

                if (! empty($backfill)) {
                    $lockedOrder->update($backfill);
                }

                return;
            }

            $statusLama = $lockedOrder->order_status;
            $metodeLabel = $metadata['metode_pembayaran'] ?? null;

            if ($isPaid) {
                if ($statusLama === 'menunggu_pembayaran') {
                    // Catat log sebelum update() dengan changed_by = NULL agar OrderObserver tidak duplikasi
                    OrderStatusLog::create([
                        'order_id' => $lockedOrder->id,
                        'changed_by' => null,
                        'status_lama' => $statusLama,
                        'status_baru' => 'diproduksi',
                        'keterangan' => 'Pembayaran terverifikasi oleh Midtrans'.($metodeLabel ? " ({$metodeLabel})" : '').'. Pesanan masuk ke tahap produksi.',
                    ]);

                    $lockedOrder->update([
                        ...$metadata,
                        'payment_status' => 'settlement',
                        'order_status' => 'diproduksi',
                        'paid_at' => $lockedOrder->paid_at ?? now(),
                    ]);
                } else {
                    $lockedOrder->update([
                        ...$metadata,
                        'payment_status' => 'settlement',
                        'paid_at' => $lockedOrder->paid_at ?? now(),
                    ]);

                    OrderStatusLog::create([
                        'order_id' => $lockedOrder->id,
                        'changed_by' => null,
                        'status_lama' => $statusLama,
                        'status_baru' => $statusLama,
                        'keterangan' => "Pembayaran Midtrans diterima (settlement), namun status pesanan sudah '{$statusLama}'. Perlu peninjauan/refund manual oleh admin.",
                    ]);
                }

                return;
            }

            if ($isExpired || $isCancelled) {
                $paymentStatus = $isExpired ? 'expire' : 'cancel';

                if ($statusLama === 'dibatalkan') {
                    // Sudah dibatalkan sebelumnya: jangan lepas stok dua kali
                    $updates = $metadata;
                    if ($lockedOrder->payment_status === 'pending') {
                        $updates['payment_status'] = $paymentStatus;
                    }
                    if (! empty($updates)) {
                        $lockedOrder->update($updates);
                    }

                    return;
                }

                if ($statusLama === 'menunggu_pembayaran') {
                    $this->releaseOrderStock($lockedOrder);

                    $alasan = $isExpired
                        ? 'kedaluwarsa (expire)'
                        : 'dibatalkan/ditolak (cancel/deny)';

                    // Catat log sebelum update() agar OrderObserver tidak melepas stok dua kali
                    OrderStatusLog::create([
                        'order_id' => $lockedOrder->id,
                        'changed_by' => null,
                        'status_lama' => $statusLama,
                        'status_baru' => 'dibatalkan',
                        'keterangan' => "Pembayaran Midtrans {$alasan}. Pesanan dibatalkan otomatis dan stok detail dikembalikan.",
                    ]);

                    $lockedOrder->update([
                        ...$metadata,
                        'payment_status' => $paymentStatus,
                        'order_status' => 'dibatalkan',
                    ]);
                }

                return;
            }

            if ($isPending && $lockedOrder->payment_status === 'pending') {
                $lockedOrder->update([
                    ...$metadata,
                    'payment_status' => 'pending',
                ]);
            }
        });

        return $order->fresh();
    }

    private function releaseOrderStock(Order $order): void
    {
        $order->loadMissing('items');

        $detailIds = $order->items
            ->pluck('product_variant_detail_id')
            ->filter()
            ->unique()
            ->sort()
            ->values()
            ->all();

        if (empty($detailIds)) {
            return;
        }

        $lockedDetails = ProductVariantDetail::whereIn('id', $detailIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        foreach ($order->items as $item) {
            $detail = $lockedDetails->get($item->product_variant_detail_id);
            if ($detail) {
                $detail->update([
                    'quantity_terpakai' => max(0, (int) $detail->quantity_terpakai - (int) $item->qty),
                ]);
            }
        }
    }
}