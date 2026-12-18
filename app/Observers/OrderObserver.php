<?php

namespace App\Observers;

use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ProductVariantDetail;
use Illuminate\Support\Facades\DB;

class OrderObserver
{
    /**
     * Catat perubahan status pesanan dan kembalikan stok terpakai bila dibatalkan otomatis (mis. Midtrans expire).
     */
    public function updated(Order $order): void
    {
        if (! $order->wasChanged('order_status')) {
            return;
        }

        $statusLama = $order->getOriginal('order_status');
        $statusBaru = $order->order_status;

        // Cegah duplikasi jika controller sudah mencatat log khusus tepat sebelum update()
        $alreadyLogged = OrderStatusLog::where('order_id', $order->id)
            ->where('status_lama', $statusLama)
            ->where('status_baru', $statusBaru)
            ->where('created_at', '>=', now()->subSeconds(5))
            ->exists();

        if ($alreadyLogged) {
            return;
        }

        DB::transaction(function () use ($order, $statusLama, $statusBaru): void {
            if ($statusBaru === 'dibatalkan' && $statusLama !== 'dibatalkan') {
                $this->releaseOrderStock($order);
            }

            OrderStatusLog::create([
                'order_id' => $order->id,
                'changed_by' => auth()->id(),
                'status_lama' => $statusLama,
                'status_baru' => $statusBaru,
                'keterangan' => $this->resolveDefaultNote($order, $statusBaru),
            ]);
        });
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
                    'quantity_terpakai' => max(0, $detail->quantity_terpakai - (int) $item->qty),
                ]);
            }
        }
    }

    private function resolveDefaultNote(Order $order, string $statusBaru): string
    {
        return match ($statusBaru) {
            'diproduksi' => 'Pembayaran terverifikasi. Pesanan masuk ke tahap produksi.',
            'siap_diambil' => 'Pesanan selesai diproduksi dan siap diambil di booth OTS.',
            'dikirim' => $order->nomor_resi
                ? "Pesanan dikirim via {$order->kurir} dengan nomor resi {$order->nomor_resi}."
                : 'Pesanan telah diserahkan ke jasa pengiriman.',
            'selesai' => 'Pesanan telah diterima pelanggan dan dinyatakan selesai.',
            'dibatalkan' => 'Pesanan dibatalkan (pembayaran kedaluwarsa/dibatalkan) dan stok detail dikembalikan.',
            default => "Status pesanan diperbarui menjadi {$statusBaru}.",
        };
    }
}
