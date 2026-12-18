<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\OrderStatusLog;
use App\Models\ProductVariantDetail;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', '');
        $metode = (string) $request->query('metode', '');
        $eventId = $request->integer('event_id');

        $ordersQuery = Order::with(['user', 'event', 'items'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('kode_pesanan', 'like', "%{$search}%")
                        ->orWhere('snapshot_nama_penerima', 'like', "%{$search}%")
                        ->orWhere('nomor_resi', 'like', "%{$search}%")
                        ->orWhereHas('user', function ($userQuery) use ($search): void {
                            $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status !== '', fn ($query) => $query->where('order_status', $status))
            ->when($metode !== '', fn ($query) => $query->where('metode_pemenuhan', $metode))
            ->when($eventId > 0, fn ($query) => $query->where('event_id', $eventId));

        $orders = $ordersQuery
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $statusCounts = Order::select('order_status', DB::raw('COUNT(*) as total'))
            ->groupBy('order_status')
            ->pluck('total', 'order_status');

        $events = Event::orderByDesc('tanggal_mulai')->get(['id', 'nama_event']);

        return view('admin.orders.index', compact(
            'orders',
            'statusCounts',
            'events'
        ));
    }

    public function show(Order $order): View
    {
        $order->load([
            'user',
            'event',
            'items.product',
            'items.productVariantDetail.variant',
            'statusLogs.changedBy',
        ]);

        $allowedStatuses = $this->getAllowedNextStatuses($order);

        return view('admin.orders.show', compact('order', 'allowedStatuses'));
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $allowedStatuses = $this->getAllowedNextStatuses($order);

        $validated = $request->validate([
            'order_status' => ['required', 'string', Rule::in($allowedStatuses)],
            'nomor_resi' => [
                Rule::requiredIf(fn () => $request->input('order_status') === 'dikirim'),
                'nullable',
                'string',
                'max:100',
            ],
            'kurir' => ['nullable', 'string', 'max:50'],
            'estimasi_selesai' => ['nullable', 'date'],
            'catatan_admin' => ['nullable', 'string', 'max:1000'],
        ], [
            'order_status.in' => 'Perpindahan status pesanan tersebut tidak valid untuk status atau metode pemenuhan saat ini.',
            'nomor_resi.required' => 'Nomor resi wajib diisi saat mengubah status pesanan menjadi Dikirim.',
        ]);

        $adminId = $request->user()->id;

        DB::transaction(function () use ($order, $validated, $adminId): void {
            $lockedOrder = Order::with('items')
                ->whereKey($order->id)
                ->lockForUpdate()
                ->firstOrFail();

            $currentAllowed = $this->getAllowedNextStatuses($lockedOrder);
            $newStatus = $validated['order_status'];

            if (! in_array($newStatus, $currentAllowed, true)) {
                throw ValidationException::withMessages([
                    'order_status' => 'Status pesanan telah berubah. Muat ulang halaman dan coba lagi.',
                ]);
            }

            $oldStatus = $lockedOrder->order_status;
            $statusChanged = $oldStatus !== $newStatus;

            if ($statusChanged && $newStatus === 'dibatalkan' && $oldStatus !== 'dibatalkan') {
                $this->releaseOrderStock($lockedOrder);
            }

            $updateData = [
                'order_status' => $newStatus,
                'estimasi_selesai' => $validated['estimasi_selesai'] ?? $lockedOrder->estimasi_selesai,
                'catatan_admin' => array_key_exists('catatan_admin', $validated)
                    ? $validated['catatan_admin']
                    : $lockedOrder->catatan_admin,
            ];

            if ($lockedOrder->metode_pemenuhan === 'ekspedisi') {
                if (! empty($validated['kurir'])) {
                    $updateData['kurir'] = $validated['kurir'];
                }
                if (array_key_exists('nomor_resi', $validated) && $validated['nomor_resi'] !== null) {
                    $updateData['nomor_resi'] = trim($validated['nomor_resi']);
                }
            }

            if ($statusChanged) {
                $keterangan = $this->buildStatusLogDescription($lockedOrder, $newStatus, $updateData);

                OrderStatusLog::create([
                    'order_id' => $lockedOrder->id,
                    'changed_by' => $adminId,
                    'status_lama' => $oldStatus,
                    'status_baru' => $newStatus,
                    'keterangan' => $keterangan,
                ]);
            }

            $lockedOrder->update($updateData);
        });

        return redirect()->route('admin.orders.show', $order)
            ->with('success', "Data pesanan {$order->kode_pesanan} berhasil diperbarui.");
    }

    /**
     * Menentukan daftar status tujuan yang sah berdasarkan status saat ini dan metode pemenuhan.
     *
     * @return array<int, string>
     */
    private function getAllowedNextStatuses(Order $order): array
    {
        $current = $order->order_status;

        return match ($current) {
            'menunggu_pembayaran' => in_array($order->payment_status, ['paid', 'settlement'], true)
                ? ['menunggu_pembayaran', 'diproduksi', 'dibatalkan']
                : ['menunggu_pembayaran', 'dibatalkan'],

            'diproduksi' => $order->metode_pemenuhan === 'ots_event'
                ? ['diproduksi', 'siap_diambil', 'dibatalkan']
                : ['diproduksi', 'dikirim', 'dibatalkan'],

            'siap_diambil' => ['siap_diambil', 'selesai'],

            'dikirim' => ['dikirim', 'selesai'],

            default => [$current],
        };
    }

    private function releaseOrderStock(Order $order): void
    {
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

    private function buildStatusLogDescription(Order $order, string $newStatus, array $updateData): string
    {
        $kurir = $updateData['kurir'] ?? $order->kurir ?? 'Ekspedisi';
        $resi = $updateData['nomor_resi'] ?? $order->nomor_resi;
        $catatan = trim((string) ($updateData['catatan_admin'] ?? ''));

        $base = match ($newStatus) {
            'diproduksi' => 'Admin memulai proses produksi pesanan.',
            'siap_diambil' => 'Pesanan selesai diproduksi dan siap diambil pelanggan di booth OTS.',
            'dikirim' => $resi
                ? "Pesanan dikirim via {$kurir} dengan nomor resi {$resi}."
                : "Pesanan dikirim via {$kurir}.",
            'selesai' => 'Pesanan telah diterima pelanggan dan diselesaikan oleh admin.',
            'dibatalkan' => 'Pesanan dibatalkan oleh admin dan stok detail dikembalikan.',
            default => "Status pesanan diubah menjadi {$newStatus}.",
        };

        return $catatan !== '' ? "{$base} Catatan: {$catatan}" : $base;
    }
}
