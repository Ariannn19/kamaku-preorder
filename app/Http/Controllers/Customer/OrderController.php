<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ProductVariantDetail;
use App\Services\MidtransService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;

        $pendingOrders = Order::where('user_id', $userId)
            ->where('order_status', 'menunggu_pembayaran')
            ->where('payment_status', 'pending')
            ->whereNotNull('snap_token')
            ->latest()
            ->take(3)
            ->get();

        if ($pendingOrders->isNotEmpty() && config('midtrans.server_key')) {
            $midtrans = app(MidtransService::class);
            foreach ($pendingOrders as $pendingOrder) {
                try {
                    $midtrans->syncTransactionStatus($pendingOrder);
                } catch (\Throwable $e) {
                    // Abaikan jika transaksi belum dibuat di sisi Midtrans (404)
                }
            }
        }

        $orders = Order::with('items')
            ->where('user_id', $userId)
            ->latest()
            ->get();

        return view('customer.checkout.orders', compact('orders'));
    }

    public function cancel(Request $request, Order $order): RedirectResponse
    {
        $userId = $request->user()->id;
        abort_if($order->user_id !== $userId, 403);

        $cancelled = DB::transaction(function () use ($order, $userId): bool {
            $lockedOrder = Order::with('items')
                ->where('id', $order->id)
                ->lockForUpdate()
                ->firstOrFail();

           if (
                $lockedOrder->order_status !== 'menunggu_pembayaran'
                || $lockedOrder->payment_status === 'settlement'
            ) {
                return false;
            }

            $detailIds = $lockedOrder->items
                ->pluck('product_variant_detail_id')
                ->filter()
                ->unique()
                ->sort()
                ->values()
                ->all();

            $lockedDetails = ! empty($detailIds)
                ? ProductVariantDetail::whereIn('id', $detailIds)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id')
                : collect();

            foreach ($lockedOrder->items as $item) {
                $detail = $lockedDetails->get($item->product_variant_detail_id);
                if ($detail) {
                    $detail->update([
                        'quantity_terpakai' => max(0, (int) $detail->quantity_terpakai - (int) $item->qty),
                    ]);
                }
            }

            $statusLama = $lockedOrder->order_status;

            // Catat log sebelum update() agar OrderObserver tidak melepas stok dan membuat log dua kali
            OrderStatusLog::create([
                'order_id' => $lockedOrder->id,
                'changed_by' => $userId,
                'status_lama' => $statusLama,
                'status_baru' => 'dibatalkan',
                'keterangan' => 'Pesanan dibatalkan oleh pelanggan sebelum pembayaran. Quantity produk dikembalikan.',
            ]);

            $lockedOrder->update([
                'order_status' => 'dibatalkan',
            ]);

            return true;
        });

        if (! $cancelled) {
            return redirect()->route('customer.orders.index')
                ->with('error', 'Pesanan tidak dapat dibatalkan karena sudah dibayar atau sedang diproses.');
        }

        return redirect()->route('customer.orders.index')
            ->with('success', "Pesanan {$order->kode_pesanan} berhasil dibatalkan dan quantity produk telah dikembalikan.");
    }
}
