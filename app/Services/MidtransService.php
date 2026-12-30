<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ProductVariantDetail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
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
     * Ambil daftar metode pembayaran dari config/midtrans.php.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function getPaymentMethods(bool $activeOnly = true): array
    {
        $methods = config('midtrans.payment_methods', []);
        if (! is_array($methods)) {
            return [];
        }

        if (! $activeOnly) {
            return $methods;
        }

        return array_filter(
            $methods,
            fn ($cfg): bool => is_array($cfg) && ($cfg['active'] ?? false) === true
        );
    }

    /**
     * Cari konfigurasi metode pembayaran aktif berdasarkan kunci tipe:kanal.
     *
     * @return array<string, mixed>|null
     */
    public static function resolvePaymentMethod(?string $paymentMethod): ?array
    {
        if ($paymentMethod === null) {
            return null;
        }

        $key = strtolower(trim($paymentMethod));
        if ($key === '') {
            return null;
        }

        $config = self::getPaymentMethods(true)[$key] ?? null;
        if (! is_array($config)) {
            return null;
        }

        return [
            'key' => $key,
            ...$config,
        ];
    }

    /**
     * Hitung biaya admin pembayaran (adding charge) dari subtotal + ongkos kirim sesuai metode terpilih.
     */
    public static function calculateAdminFee(int $baseAmount, ?string $paymentMethod = null): int
    {
        if ($baseAmount <= 0 || $paymentMethod === null || trim($paymentMethod) === '') {
            return 0;
        }

        $methodConfig = self::resolvePaymentMethod($paymentMethod);
        if ($methodConfig === null) {
            throw new RuntimeException("Metode pembayaran '{$paymentMethod}' tidak valid atau tidak aktif.");
        }

        $flat = max(0, (int) ($methodConfig['fee_flat'] ?? 0));
        $percent = max(0.0, (float) ($methodConfig['fee_percent'] ?? 0));
        $percentFee = $percent > 0 ? (int) ceil(round($baseAmount * ($percent / 100), 8)) : 0;

        return $flat + $percentFee;
    }

    /**
     * Bentuk kode metode pembayaran format Opsi 3A (tipe:kanal) dari payload webhook/Status API Midtrans.
     */
    public static function extractPaymentMethodFromPayload(array|object $payload): ?string
    {
        $paymentType = data_get($payload, 'payment_type');
        if (! is_string($paymentType)) {
            return null;
        }

        $type = preg_replace('/\s+/', '', strtolower(trim($paymentType)));
        if ($type === '' || $type === null) {
            return null;
        }

        if (str_contains($type, ':')) {
            return mb_substr($type, 0, 50);
        }

        $subChannel = null;

        if ($type === 'bank_transfer') {
            $vaBank = data_get($payload, 'va_numbers.0.bank');
            if (is_string($vaBank) && trim($vaBank) !== '') {
                $subChannel = $vaBank;
            } else {
                $permataVa = data_get($payload, 'permata_va_number');
                if ((is_string($permataVa) && trim($permataVa) !== '') || is_numeric($permataVa)) {
                    $subChannel = 'permata';
                }
            }
        } elseif ($type === 'cstore') {
            $store = data_get($payload, 'store');
            if (is_string($store) && trim($store) !== '') {
                $subChannel = $store;
            }
        }

        if ($subChannel !== null) {
            $normalizedChannel = preg_replace('/\s+/', '', strtolower(trim($subChannel)));
            if ($normalizedChannel !== '' && $normalizedChannel !== null) {
                return mb_substr("{$type}:{$normalizedChannel}", 0, 50);
            }
        }

        return mb_substr($type, 0, 50);
    }

    public function createSnapToken(Order $order, ?string $paymentMethod = null): string
    {
        $order->loadMissing(['user', 'items']);

        $existingMethod = $order->metode_pembayaran !== null && trim($order->metode_pembayaran) !== ''
            ? strtolower(trim($order->metode_pembayaran))
            : null;
        $requestedMethod = $paymentMethod !== null && trim($paymentMethod) !== ''
            ? strtolower(trim($paymentMethod))
            : null;

        if ($requestedMethod !== null && $existingMethod !== null && $requestedMethod !== $existingMethod) {
            throw new RuntimeException('Metode pembayaran tidak sesuai dengan biaya layanan pada pesanan.');
        }

        $selectedMethod = $requestedMethod ?? $existingMethod;
        $resolvedMethodKey = null;
        $enabledPayments = null;

        if ($selectedMethod !== null) {
            $methodConfig = self::resolvePaymentMethod($selectedMethod);
            if ($methodConfig === null) {
                throw new RuntimeException("Metode pembayaran '{$selectedMethod}' tidak valid atau tidak aktif.");
            }

            $resolvedMethodKey = $methodConfig['key'];
            $enabledPayments = $methodConfig['enabled_payments'] ?? null;
        }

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

        if (is_array($enabledPayments) && ! empty($enabledPayments)) {
            $params['enabled_payments'] = array_values($enabledPayments);
        }

        $snapToken = Snap::getSnapToken($params);

        $orderUpdates = [
            'snap_token' => $snapToken,
            'payment_expired_at' => $expiredAt,
        ];

        if ($resolvedMethodKey !== null && $existingMethod === null) {
            $orderUpdates['metode_pembayaran'] = $resolvedMethodKey;
        }

        $order->update($orderUpdates);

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

        $grossAmount = $statusResponse->gross_amount ?? null;
        if (
            $grossAmount === null
            || ! is_numeric((string) $grossAmount)
            || (int) round((float) $grossAmount) !== (int) $order->total_bayar
        ) {
            Log::warning('Midtrans status sync gross_amount mismatch', [
                'order_id' => $order->kode_pesanan,
                'expected' => (int) $order->total_bayar,
                'received' => $grossAmount,
            ]);

            throw new RuntimeException('Nominal pembayaran Midtrans tidak sesuai dengan total bayar pesanan.');
        }

        $paymentMethod = self::extractPaymentMethodFromPayload($statusResponse);

        return $this->applyTransactionUpdate(
            $order,
            (string) ($statusResponse->transaction_status ?? ''),
            isset($statusResponse->fraud_status) ? (string) $statusResponse->fraud_status : null,
            isset($statusResponse->transaction_id) ? (string) $statusResponse->transaction_id : null,
            $paymentMethod,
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
            $normalizedPayment = preg_replace('/\s+/', '', strtolower(trim($paymentType)));
            if ($normalizedPayment !== '' && $normalizedPayment !== null) {
                $metadata['metode_pembayaran'] = mb_substr($normalizedPayment, 0, 50);
            }
        }

        $isPaid = $transactionStatus === 'settlement'
            || ($transactionStatus === 'capture' && $fraudStatus === 'accept');
        $isExpired = $transactionStatus === 'expire';
        $isDenied = $transactionStatus === 'deny'
            || ($transactionStatus === 'capture' && $fraudStatus === 'deny');
        $isCancelled = $transactionStatus === 'cancel';
        $isPending = $transactionStatus === 'pending'
            || ($transactionStatus === 'capture' && $fraudStatus === 'challenge');

        DB::transaction(function () use ($order, $metadata, $isPaid, $isExpired, $isDenied, $isCancelled, $isPending): void {
            $lockedOrder = Order::whereKey($order->id)->lockForUpdate()->first();
            if (! $lockedOrder) {
                return;
            }

            // Cegah payload generik (mis. 'bank_transfer' / 'cstore') menimpa metode spesifik ('bank_transfer:bca')
            $incomingMethod = $metadata['metode_pembayaran'] ?? null;
            $existingMethod = $lockedOrder->metode_pembayaran;
            if ($incomingMethod !== null && $existingMethod !== null) {
                $isIncomingGeneric = ! str_contains($incomingMethod, ':');
                $isExistingSpecificForSameType = str_starts_with($existingMethod, $incomingMethod.':');
                if ($isIncomingGeneric && $isExistingSpecificForSameType) {
                    unset($metadata['metode_pembayaran']);
                }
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
            $metodeLabel = $metadata['metode_pembayaran'] ?? $lockedOrder->metode_pembayaran;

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

            if ($isExpired || $isDenied || $isCancelled) {
                $paymentStatus = match (true) {
                    $isExpired => 'expire',
                    $isDenied => 'deny',
                    default => 'cancel',
                };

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

                    $alasan = match (true) {
                        $isExpired => 'kedaluwarsa (expire)',
                        $isDenied => 'ditolak (deny)',
                        default => 'dibatalkan (cancel)',
                    };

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
