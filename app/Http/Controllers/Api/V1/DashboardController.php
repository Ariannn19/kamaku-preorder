<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Product;
use App\Services\ReportQueryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request, ReportQueryService $reportQuery): JsonResponse
    {
        $range = (string) $request->query('range', '30d');
        if (! in_array($range, ['7d', '30d', '90d', 'all'], true)) {
            $range = '30d';
        }

        $filterParams = $request->query->all();
        $hasCustomDate = $request->filled('date_from') || $request->filled('date_to');

        if (! $hasCustomDate && $range !== 'all') {
            $days = match ($range) {
                '7d' => 7,
                '90d' => 90,
                default => 30,
            };

            $filterParams['date_from'] = now()->subDays($days - 1)->toDateString();
            $filterParams['date_to'] = now()->toDateString();
        }

        $filterRequest = Request::create($request->path(), 'GET', $filterParams);

        $baseQuery = $reportQuery->buildFilteredOrderQuery($filterRequest);

        // Hanya hitung omzet dari transaksi yang sudah lunas (settlement)
        $paidQuery = (clone $baseQuery)->where('orders.payment_status', 'settlement');
        $salesSummary = $reportQuery->getSalesSummary($paidQuery);

        $totalOrders = (clone $baseQuery)->count();
        $pendingOrders = (clone $baseQuery)
            ->where('orders.order_status', 'menunggu_pembayaran')
            ->count();

        $activeProducts = Product::query()
            ->where('status_katalog', '!=', 'diarsipkan')
            ->where('is_po_open', true)
            ->count();

        $statusCounts = (clone $baseQuery)
            ->select('orders.order_status', DB::raw('COUNT(*) as total'))
            ->groupBy('orders.order_status')
            ->pluck('total', 'orders.order_status');

        $orderLabels = ReportQueryService::orderStatusLabels();
        $paymentLabels = ReportQueryService::paymentStatusLabels();
        $fulfillmentLabels = ReportQueryService::fulfillmentMethodLabels();

        $ordersByStatus = collect(ReportQueryService::VALID_ORDER_STATUSES)
            ->map(fn (string $status) => [
                'status' => $status,
                'label' => $orderLabels[$status] ?? $status,
                'count' => (int) ($statusCounts[$status] ?? 0),
            ])
            ->values();

        $recentOrders = (clone $baseQuery)
            ->select([
                'orders.id',
                'orders.kode_pesanan',
                'orders.user_id',
                'orders.event_id',
                'orders.snapshot_nama_penerima',
                'orders.metode_pemenuhan',
                'orders.payment_status',
                'orders.metode_pembayaran',
                'orders.order_status',
                'orders.subtotal',
                'orders.ongkos_kirim',
                'orders.biaya_admin_midtrans',
                'orders.total_bayar',
                'orders.paid_at',
                'orders.created_at',
            ])
            ->withCount('items')
            ->with([
                'user:id,name,email',
                'event' => fn ($query) => $query->withTrashed()->select(['id', 'nama_event', 'lokasi_booth_ots', 'deleted_at']),
            ])
            ->orderByDesc('orders.created_at')
            ->limit(10)
            ->get()
            ->map(fn (Order $order) => [
                'id' => $order->id,
                'kode_pesanan' => $order->kode_pesanan,
                'customer_name' => $order->snapshot_nama_penerima ?: ($order->user?->name ?? '-'),
                'event_label' => ReportQueryService::formatEventLabel($order->event),
                'metode_pemenuhan' => $order->metode_pemenuhan,
                'metode_pemenuhan_label' => $fulfillmentLabels[$order->metode_pemenuhan] ?? $order->metode_pemenuhan,
                'payment_status' => $order->payment_status,
                'payment_status_label' => $paymentLabels[$order->payment_status] ?? $order->payment_status,
                'payment_method_label' => ReportQueryService::formatPaymentMethod($order->metode_pembayaran),
                'order_status' => $order->order_status,
                'order_status_label' => $orderLabels[$order->order_status] ?? $order->order_status,
                'items_count' => (int) $order->items_count,
                'total_bayar' => $order->total_bayar,
                'paid_at' => $order->paid_at?->toISOString(),
                'created_at' => $order->created_at?->toISOString(),
            ])
            ->values();

        return response()->json([
            'range' => $hasCustomDate ? 'custom' : $range,
            'period' => [
                'date_from' => $filterParams['date_from'] ?? null,
                'date_to' => $filterParams['date_to'] ?? null,
                'date_by' => $reportQuery->resolveDateBy($filterRequest),
            ],
            'summary' => [
                'total_orders' => $totalOrders,
                'paid_orders' => $salesSummary['total_orders'],
                'pending_orders' => $pendingOrders,
                'total_revenue' => $salesSummary['total_pembayaran'],
                'active_products' => $activeProducts,
            ],
            'sales' => $salesSummary,
            'orders_by_status' => $ordersByStatus,
            'recent_orders' => $recentOrders,
        ]);
    }
}