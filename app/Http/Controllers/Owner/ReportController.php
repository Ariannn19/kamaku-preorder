<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ReportController extends Controller
{
    private const VALID_TABS = [
        'sales',
        'production',
        'fulfillment',
    ];

    private const VALID_PAYMENT_STATUSES = [
        'pending',
        'settlement',
        'expire',
        'cancel',
    ];

    private const VALID_ORDER_STATUSES = [
        'menunggu_pembayaran',
        'diproduksi',
        'siap_diambil',
        'dikirim',
        'selesai',
        'dibatalkan',
    ];

    private const VALID_FULFILLMENT_METHODS = [
        'ekspedisi',
        'ots_event',
    ];

    public function index(Request $request): View
    {
        $tab = (string) $request->query('tab', 'sales');
        if (! in_array($tab, self::VALID_TABS, true)) {
            $tab = 'sales';
        }

        $baseQuery = Order::query();
        $this->applyFilters($baseQuery, $request);

        // Ringkasan omzet sesuai filter aktif (1 query agregasi)
        $summaryAgg = (clone $baseQuery)
            ->selectRaw('
                COUNT(*) as total_orders,
                COALESCE(SUM(subtotal), 0) as total_subtotal,
                COALESCE(SUM(ongkos_kirim), 0) as total_ongkir,
                COALESCE(SUM(total_bayar), 0) as total_omzet
            ')
            ->first();

        $salesSummary = [
            'total_orders' => (int) ($summaryAgg->total_orders ?? 0),
            'total_subtotal' => (float) ($summaryAgg->total_subtotal ?? 0),
            'total_ongkir' => (float) ($summaryAgg->total_ongkir ?? 0),
            'total_omzet' => (float) ($summaryAgg->total_omzet ?? 0),
        ];

        // Hanya jalankan query dataset untuk tab yang sedang aktif
        $salesOrders = collect();
        $productionRows = collect();
        $fulfillmentOrders = collect();

        if ($tab === 'sales') {
            $salesOrders = (clone $baseQuery)
                ->with(['user:id,name,email', 'event:id,nama_event'])
                ->latest('orders.created_at')
                ->paginate(15)
                ->withQueryString();
        } elseif ($tab === 'production') {
            $filteredOrderIds = (clone $baseQuery)->select('orders.id');

            $productionRows = DB::table('order_items')
                ->whereIn('order_items.order_id', $filteredOrderIds)
                ->select(
                    'order_items.snapshot_nama_produk',
                    'order_items.snapshot_warna',
                    'order_items.snapshot_ukuran',
                    DB::raw('COUNT(DISTINCT order_items.order_id) as total_orders'),
                    DB::raw('COALESCE(SUM(order_items.qty), 0) as total_qty'),
                    DB::raw('COALESCE(SUM(order_items.subtotal_item), 0) as total_subtotal')
                )
                ->groupBy(
                    'order_items.snapshot_nama_produk',
                    'order_items.snapshot_warna',
                    'order_items.snapshot_ukuran'
                )
                ->orderBy('order_items.snapshot_nama_produk')
                ->orderBy('order_items.snapshot_warna')
                ->orderBy('order_items.snapshot_ukuran')
                ->get();
        } else {
            $fulfillmentOrders = (clone $baseQuery)
                ->with(['user:id,name,email', 'event:id,nama_event,lokasi_booth_ots'])
                ->latest('orders.created_at')
                ->paginate(15)
                ->withQueryString();
        }

        // Opsi dropdown filter (tetap muncul meski tabel orders masih kosong)
        $events = Event::query()
            ->orderByDesc('tanggal_mulai')
            ->get(['id', 'nama_event']);

        $categories = Category::query()
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori']);

        $paymentStatuses = self::VALID_PAYMENT_STATUSES;
        $orderStatuses = self::VALID_ORDER_STATUSES;
        $fulfillmentMethods = self::VALID_FULFILLMENT_METHODS;

        return view('owner.reports.index', compact(
            'tab',
            'salesSummary',
            'salesOrders',
            'productionRows',
            'fulfillmentOrders',
            'events',
            'categories',
            'paymentStatuses',
            'orderStatuses',
            'fulfillmentMethods'
        ));
    }

    public function show(Order $order): View
    {
        $order->load([
            'user:id,name,email,phone',
            'event:id,nama_event,lokasi_booth_ots,tanggal_mulai,tanggal_berakhir',
            'items',
            'statusLogs' => fn ($query) => $query->with('changedBy:id,name,role')->latest('created_at'),
        ]);

        return view('owner.orders.show', compact('order'));
    }

    private function applyFilters(Builder $query, Request $request): void
    {
        // 1. Pencarian kata kunci
        $search = trim((string) $request->query('q', ''));
        if ($search !== '') {
            $query->where(function (Builder $sub) use ($search): void {
                $sub->where('orders.kode_pesanan', 'like', "%{$search}%")
                    ->orWhere('orders.snapshot_nama_penerima', 'like', "%{$search}%")
                    ->orWhere('orders.nomor_resi', 'like', "%{$search}%")
                    ->orWhereHas('user', function (Builder $userQuery) use ($search): void {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // 2. Filter Event / PO General (Non-Event)
        if ($request->filled('event_id')) {
            $eventId = (string) $request->query('event_id');

            if ($eventId === 'non_event') {
                $query->whereNull('orders.event_id');
            } elseif (ctype_digit($eventId)) {
                $query->where('orders.event_id', (int) $eventId);
            }
        }

        // 3. Filter Kategori Produk
        if ($request->filled('category_id')) {
            $categoryIds = collect((array) $request->query('category_id'))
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

        // 4. Filter Metode Pemenuhan
        $metode = (string) $request->query('metode_pemenuhan', '');
        if (in_array($metode, self::VALID_FULFILLMENT_METHODS, true)) {
            $query->where('orders.metode_pemenuhan', $metode);
        }

        // 5. Filter Status Pembayaran
        $paymentStatus = (string) $request->query('payment_status', '');
        if (in_array($paymentStatus, self::VALID_PAYMENT_STATUSES, true)) {
            $query->where('orders.payment_status', $paymentStatus);
        }

        // 6. Filter Status Pesanan
        $orderStatus = (string) $request->query('order_status', '');
        if (in_array($orderStatus, self::VALID_ORDER_STATUSES, true)) {
            $query->where('orders.order_status', $orderStatus);
        }

        // 7. Filter Rentang Tanggal Transaksi
        if ($request->filled('date_from')) {
            $query->whereDate('orders.created_at', '>=', (string) $request->query('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->whereDate('orders.created_at', '<=', (string) $request->query('date_to'));
        }
    }
}
