<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $now = Carbon::now();

        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
        ];

        $namaBulanSingkat = [
            1 => 'Jan',
            2 => 'Feb',
            3 => 'Mar',
            4 => 'Apr',
            5 => 'Mei',
            6 => 'Jun',
            7 => 'Jul',
            8 => 'Agu',
            9 => 'Sep',
            10 => 'Okt',
            11 => 'Nov',
            12 => 'Des',
        ];

        $currentMonthLabel = $namaBulan[$now->month].' '.$now->year;
        $startOfCurrentMonth = $now->copy()->startOfMonth();
        $endOfCurrentMonth = $now->copy()->endOfMonth();
        $startBound = $startOfCurrentMonth->toDateTimeString();
        $endBound = $endOfCurrentMonth->toDateTimeString();

        $currentMonthAgg = Order::query()
            ->where('payment_status', 'settlement')
            ->where('order_status', '!=', 'dibatalkan')
            ->whereRaw('COALESCE(paid_at, created_at) BETWEEN ? AND ?', [$startBound, $endBound])
            ->selectRaw('
                COUNT(*) as total_orders,
                COALESCE(SUM(subtotal), 0) as penjualan_produk,
                COALESCE(SUM(ongkos_kirim), 0) as total_ongkir,
                COALESCE(SUM(biaya_admin_midtrans), 0) as total_biaya_admin,
                COALESCE(SUM(total_bayar), 0) as total_pembayaran
            ')
            ->first();

        $currentMonthUnit = (int) DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'settlement')
            ->where('orders.order_status', '!=', 'dibatalkan')
            ->whereRaw('COALESCE(orders.paid_at, orders.created_at) BETWEEN ? AND ?', [$startBound, $endBound])
            ->sum('order_items.qty');

        $totalPesananBulanIni = (int) ($currentMonthAgg->total_orders ?? 0);
        $penjualanProdukBulanIni = (int) ($currentMonthAgg->penjualan_produk ?? 0);

        $monthlySummary = [
            'month_label' => $currentMonthLabel,
            'date_from' => $startOfCurrentMonth->toDateString(),
            'date_to' => $endOfCurrentMonth->toDateString(),
            'penjualan_produk' => $penjualanProdukBulanIni,
            'total_ongkir' => (int) ($currentMonthAgg->total_ongkir ?? 0),
            'total_biaya_admin' => (int) ($currentMonthAgg->total_biaya_admin ?? 0),
            'total_pembayaran' => (int) ($currentMonthAgg->total_pembayaran ?? 0),
            'total_pesanan' => $totalPesananBulanIni,
            'total_unit' => $currentMonthUnit,
            'rata_rata_omzet' => $totalPesananBulanIni > 0 ? $penjualanProdukBulanIni / $totalPesananBulanIni : 0.0,
        ];

        $startMonth = $now->copy()->subMonths(11)->startOfMonth();

        $paidOrdersPeriod = Order::query()
            ->where('payment_status', 'settlement')
            ->where('order_status', '!=', 'dibatalkan')
            ->whereRaw('COALESCE(paid_at, created_at) >= ?', [$startMonth->toDateTimeString()])
            ->get(['paid_at', 'created_at', 'subtotal', 'ongkos_kirim', 'biaya_admin_midtrans', 'total_bayar']);

        $groupedByDate = $paidOrdersPeriod
            ->filter(fn (Order $order) => ($order->paid_at ?? $order->created_at) >= $startOfCurrentMonth)
            ->groupBy(fn (Order $order) => ($order->paid_at ?? $order->created_at)->format('Y-m-d'));

        $dailyRevenues = collect();
        for ($day = 1; $day <= $now->day; $day++) {
            $cursorDate = $startOfCurrentMonth->copy()->day($day);
            $dateKey = $cursorDate->format('Y-m-d');
            $ordersInDay = $groupedByDate->get($dateKey, collect());

            $dailyRevenues->push([
                'date' => $dateKey,
                'label' => sprintf('%02d %s %d', $day, $namaBulanSingkat[$cursorDate->month], $cursorDate->year),
                'total_orders' => $ordersInDay->count(),
                'penjualan_produk' => (int) $ordersInDay->sum('subtotal'),
                'total_ongkir' => (int) $ordersInDay->sum('ongkos_kirim'),
                'total_biaya_admin' => (int) $ordersInDay->sum('biaya_admin_midtrans'),
                'total_pembayaran' => (int) $ordersInDay->sum('total_bayar'),
            ]);
        }

        $groupedByMonth = $paidOrdersPeriod->groupBy(
            fn (Order $order) => ($order->paid_at ?? $order->created_at)->format('Y-m')
        );

        $monthlyRevenues = collect();
        for ($i = 0; $i < 12; $i++) {
            $cursor = $startMonth->copy()->addMonths($i);
            $monthKey = $cursor->format('Y-m');
            $ordersInMonth = $groupedByMonth->get($monthKey, collect());

            $monthlyRevenues->push([
                'month_key' => $monthKey,
                'label' => $namaBulan[$cursor->month].' '.$cursor->year,
                'date_from' => $cursor->copy()->startOfMonth()->toDateString(),
                'date_to' => $cursor->copy()->endOfMonth()->toDateString(),
                'total_orders' => $ordersInMonth->count(),
                'penjualan_produk' => (int) $ordersInMonth->sum('subtotal'),
                'total_ongkir' => (int) $ordersInMonth->sum('ongkos_kirim'),
                'total_biaya_admin' => (int) $ordersInMonth->sum('biaya_admin_midtrans'),
                'total_pembayaran' => (int) $ordersInMonth->sum('total_bayar'),
            ]);
        }

        $eventOrderStats = Order::query()
            ->where('payment_status', 'settlement')
            ->where('order_status', '!=', 'dibatalkan')
            ->select(
                'event_id',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('COALESCE(SUM(subtotal), 0) as penjualan_produk'),
                DB::raw('COALESCE(SUM(biaya_admin_midtrans), 0) as total_biaya_admin'),
                DB::raw('COALESCE(SUM(total_bayar), 0) as total_pembayaran')
            )
            ->groupBy('event_id')
            ->get()
            ->keyBy(fn ($row) => $row->event_id === null ? 'non_event' : (string) $row->event_id);

        $eventUnitStats = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'settlement')
            ->where('orders.order_status', '!=', 'dibatalkan')
            ->select('orders.event_id', DB::raw('COALESCE(SUM(order_items.qty), 0) as total_qty'))
            ->groupBy('orders.event_id')
            ->get()
            ->keyBy(fn ($row) => $row->event_id === null ? 'non_event' : (string) $row->event_id);

        $eventSummaries = collect([
            [
                'filter_key' => 'non_event',
                'nama_event' => 'PO General (Non-Event)',
                'is_archived' => false,
                'lokasi_booth_ots' => '-',
                'total_orders' => (int) ($eventOrderStats->get('non_event')->total_orders ?? 0),
                'total_qty' => (int) ($eventUnitStats->get('non_event')->total_qty ?? 0),
                'penjualan_produk' => (int) ($eventOrderStats->get('non_event')->penjualan_produk ?? 0),
                'total_biaya_admin' => (int) ($eventOrderStats->get('non_event')->total_biaya_admin ?? 0),
                'total_pembayaran' => (int) ($eventOrderStats->get('non_event')->total_pembayaran ?? 0),
            ],
        ]);

        $events = Event::withTrashed()
            ->orderByDesc('tanggal_mulai')
            ->get(['id', 'nama_event', 'lokasi_booth_ots', 'deleted_at']);

        foreach ($events as $event) {
            $key = (string) $event->id;
            $eventSummaries->push([
                'filter_key' => $key,
                'nama_event' => $event->nama_event,
                'is_archived' => $event->trashed(),
                'lokasi_booth_ots' => $event->lokasi_booth_ots ?: '-',
                'total_orders' => (int) ($eventOrderStats->get($key)->total_orders ?? 0),
                'total_qty' => (int) ($eventUnitStats->get($key)->total_qty ?? 0),
                'penjualan_produk' => (int) ($eventOrderStats->get($key)->penjualan_produk ?? 0),
                'total_biaya_admin' => (int) ($eventOrderStats->get($key)->total_biaya_admin ?? 0),
                'total_pembayaran' => (int) ($eventOrderStats->get($key)->total_pembayaran ?? 0),
            ]);
        }

        $topProducts = DB::table('order_items')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'settlement')
            ->where('orders.order_status', '!=', 'dibatalkan')
            ->select(
                'order_items.snapshot_nama_produk',
                DB::raw('COUNT(DISTINCT order_items.order_id) as total_orders'),
                DB::raw('COALESCE(SUM(order_items.qty), 0) as total_qty'),
                DB::raw('COALESCE(SUM(order_items.subtotal_item), 0) as total_penjualan')
            )
            ->groupBy('order_items.snapshot_nama_produk')
            ->orderByDesc('total_qty')
            ->orderByDesc('total_penjualan')
            ->limit(5)
            ->get();

        $categoryStats = DB::table('category_product')
            ->join('order_items', 'category_product.product_id', '=', 'order_items.product_id')
            ->join('orders', 'order_items.order_id', '=', 'orders.id')
            ->where('orders.payment_status', 'settlement')
            ->where('orders.order_status', '!=', 'dibatalkan')
            ->select(
                'category_product.category_id',
                DB::raw('COUNT(DISTINCT orders.id) as total_orders'),
                DB::raw('COALESCE(SUM(order_items.qty), 0) as total_qty'),
                DB::raw('COALESCE(SUM(order_items.subtotal_item), 0) as total_penjualan')
            )
            ->groupBy('category_product.category_id')
            ->get()
            ->keyBy('category_id');

        $categorySummaries = Category::query()
            ->orderBy('nama_kategori')
            ->get(['id', 'nama_kategori'])
            ->map(function (Category $category) use ($categoryStats) {
                $stat = $categoryStats->get($category->id);

                return [
                    'id' => $category->id,
                    'nama_kategori' => $category->nama_kategori,
                    'total_orders' => (int) ($stat->total_orders ?? 0),
                    'total_qty' => (int) ($stat->total_qty ?? 0),
                    'total_penjualan' => (int) ($stat->total_penjualan ?? 0),
                ];
            })
            ->sortByDesc('total_penjualan')
            ->values();

        $channelRaw = Order::query()
            ->where('payment_status', 'settlement')
            ->where('order_status', '!=', 'dibatalkan')
            ->select(
                'metode_pemenuhan',
                DB::raw('COUNT(*) as total_orders'),
                DB::raw('COALESCE(SUM(subtotal), 0) as penjualan_produk'),
                DB::raw('COALESCE(SUM(biaya_admin_midtrans), 0) as total_biaya_admin'),
                DB::raw('COALESCE(SUM(total_bayar), 0) as total_pembayaran')
            )
            ->groupBy('metode_pemenuhan')
            ->get()
            ->keyBy('metode_pemenuhan');

        $ekspedisiOrders = (int) ($channelRaw->get('ekspedisi')->total_orders ?? 0);
        $otsOrders = (int) ($channelRaw->get('ots_event')->total_orders ?? 0);
        $totalChannelOrders = $ekspedisiOrders + $otsOrders;

        $channelSummary = [
            [
                'method_key' => 'ekspedisi',
                'label' => 'Kirim Ekspedisi',
                'total_orders' => $ekspedisiOrders,
                'percentage' => $totalChannelOrders > 0 ? round(($ekspedisiOrders / $totalChannelOrders) * 100, 1) : 0.0,
                'penjualan_produk' => (int) ($channelRaw->get('ekspedisi')->penjualan_produk ?? 0),
                'total_biaya_admin' => (int) ($channelRaw->get('ekspedisi')->total_biaya_admin ?? 0),
                'total_pembayaran' => (int) ($channelRaw->get('ekspedisi')->total_pembayaran ?? 0),
            ],
            [
                'method_key' => 'ots_event',
                'label' => 'Ambil di Booth OTS Event',
                'total_orders' => $otsOrders,
                'percentage' => $totalChannelOrders > 0 ? round(($otsOrders / $totalChannelOrders) * 100, 1) : 0.0,
                'penjualan_produk' => (int) ($channelRaw->get('ots_event')->penjualan_produk ?? 0),
                'total_biaya_admin' => (int) ($channelRaw->get('ots_event')->total_biaya_admin ?? 0),
                'total_pembayaran' => (int) ($channelRaw->get('ots_event')->total_pembayaran ?? 0),
            ],
        ];

        return view('owner.dashboard', compact(
            'monthlySummary',
            'currentMonthLabel',
            'dailyRevenues',
            'monthlyRevenues',
            'eventSummaries',
            'topProducts',
            'categorySummaries',
            'channelSummary'
        ));
    }
}
