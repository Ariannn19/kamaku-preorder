<?php

namespace App\Http\Controllers\Admin;

use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

trait OrderFilterTrait
{
    /**
     * Daftar nilai enum valid sesuai skema tabel orders.
     */
    protected const VALID_PAYMENT_STATUSES = [
        'pending',
        'settlement',
        'expire',
        'cancel',
    ];

    protected const VALID_ORDER_STATUSES = [
        'menunggu_pembayaran',
        'diproduksi',
        'siap_diambil',
        'dikirim',
        'selesai',
        'dibatalkan',
    ];

    protected const VALID_FULFILLMENT_METHODS = [
        'ekspedisi',
        'ots_event',
    ];

    /**
     * Membangun query daftar pesanan dengan pencarian dan multi-filter.
     *
     * @return Builder<Order>
     */
    protected function buildFilteredOrdersQuery(Request $request): Builder
    {
        $query = Order::query()
            ->with([
                'user:id,name,email,phone',
                'event:id,nama_event,lokasi_booth_ots,tanggal_mulai,tanggal_berakhir',
                'items.product:id,nama_produk,event_id',
                'items.product.categories:id,nama_kategori,slug',
                'items.productVariant:id,product_id,warna,ukuran,kuota_po,kuota_terpakai',
            ]);

        // 1. Pencarian kata kunci (kode pesanan, penerima, resi, atau akun customer)
        $search = trim((string) $request->input('q', ''));
        if ($search !== '') {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('snapshot_nama_penerima', 'like', "%{$search}%")
                    ->orWhere('nomor_resi', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Filter Event / Non-Event (PO General)
        if ($request->filled('event_id')) {
            $eventFilter = (string) $request->input('event_id');

            if ($eventFilter === 'non_event') {
                $query->whereNull('event_id');
            } elseif (ctype_digit($eventFilter)) {
                $query->where('event_id', (int) $eventFilter);
            }
        }

        // 3. Filter Multi-Tag Kategori (mendukung 1 ID maupun array category_id[])
        if ($request->filled('category_id')) {
            $categoryIds = collect((array) $request->input('category_id'))
                ->filter(fn ($id) => is_numeric($id))
                ->map(fn ($id) => (int) $id)
                ->values()
                ->all();

            if ($categoryIds !== []) {
                $query->whereHas('items.product.categories', function (Builder $catQuery) use ($categoryIds): void {
                    $catQuery->whereIn('categories.id', $categoryIds);
                });
            }
        }

        // 4. Filter Metode Pemenuhan (ekspedisi / ots_event)
        $metode = (string) $request->input('metode_pemenuhan', '');
        if (in_array($metode, self::VALID_FULFILLMENT_METHODS, true)) {
            $query->where('metode_pemenuhan', $metode);
        }

        // 5. Filter Status Pembayaran Midtrans
        $paymentStatus = (string) $request->input('payment_status', '');
        if (in_array($paymentStatus, self::VALID_PAYMENT_STATUSES, true)) {
            $query->where('payment_status', $paymentStatus);
        }

        // 6. Filter Status Pengerjaan / Pengiriman
        $orderStatus = (string) $request->input('order_status', '');
        if (in_array($orderStatus, self::VALID_ORDER_STATUSES, true)) {
            $query->where('order_status', $orderStatus);
        }

        // 7. Filter Rentang Tanggal Transaksi
        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', (string) $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', (string) $request->input('date_to'));
        }

        return $query->latest('created_at');
    }

    /**
     * Mengembalikan daftar pesanan terpaginasi sambil mempertahankan parameter filter di URL.
     */
    protected function paginateFilteredOrders(Request $request, int $perPage = 15): LengthAwarePaginator
    {
        return $this->buildFilteredOrdersQuery($request)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * Menyediakan data referensi dropdown filter untuk tampilan Admin & Owner.
     *
     * @return array<string, mixed>
     */
    protected function getOrderFilterOptions(): array
    {
        return [
            'events' => Event::query()
                ->orderByDesc('tanggal_mulai')
                ->get(['id', 'nama_event', 'tanggal_mulai', 'tanggal_berakhir']),
            'categories' => Category::query()
                ->orderBy('nama_kategori')
                ->get(['id', 'nama_kategori', 'slug']),
            'paymentStatuses' => [
                'pending' => 'Menunggu Pembayaran (Pending)',
                'settlement' => 'Lunas (Settlement)',
                'expire' => 'Kedaluwarsa (Expire)',
                'cancel' => 'Dibatalkan (Cancel)',
            ],
            'orderStatuses' => [
                'menunggu_pembayaran' => 'Menunggu Pembayaran',
                'diproduksi' => 'Dalam Produksi',
                'siap_diambil' => 'Siap Diambil (OTS)',
                'dikirim' => 'Dikirim (Ekspedisi)',
                'selesai' => 'Selesai',
                'dibatalkan' => 'Dibatalkan',
            ],
            'fulfillmentMethods' => [
                'ekspedisi' => 'Kirim Ekspedisi',
                'ots_event' => 'Ambil OTS Event',
            ],
        ];
    }
}
