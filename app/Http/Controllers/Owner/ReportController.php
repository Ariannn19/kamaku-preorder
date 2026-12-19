<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\ReportExportService;
use App\Services\ReportQueryService;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportQueryService $queryService,
        private readonly ReportExportService $exportService
    ) {}

    public function index(Request $request): View
    {
        $tab = $this->resolveTab($request);
        $baseQuery = $this->queryService->buildFilteredOrderQuery($request);

        $salesSummary = $tab === 'sales' ? $this->queryService->getSalesSummary($baseQuery) : null;
        $salesOrders = collect();
        $productionRows = collect();
        $fulfillmentOrders = collect();

        if ($tab === 'sales') {
            $salesOrders = (clone $baseQuery)
                ->with([
                    'user:id,name,email',
                    'event' => fn ($q) => $q->withTrashed()->select('id', 'nama_event', 'deleted_at'),
                ])
                ->latest('orders.created_at')
                ->paginate(15)
                ->withQueryString();
        } elseif ($tab === 'production') {
            $productionRows = $this->queryService->getProductionRows($baseQuery);
        } else {
            $fulfillmentOrders = (clone $baseQuery)
                ->with([
                    'user:id,name,email',
                    'event' => fn ($q) => $q->withTrashed()->select('id', 'nama_event', 'lokasi_booth_ots', 'deleted_at'),
                ])
                ->latest('orders.created_at')
                ->paginate(15)
                ->withQueryString();
        }

        return view('owner.reports.index', array_merge(
            $this->queryService->getFilterOptions(),
            [
                'tab' => $tab,
                'allowedTabs' => ReportQueryService::OWNER_TABS,
                'reportRoute' => 'owner.reports',
                'exportRoute' => 'owner.reports.export',
                'orderShowRoute' => 'owner.orders.show',
                'salesSummary' => $salesSummary,
                'salesOrders' => $salesOrders,
                'productionRows' => $productionRows,
                'fulfillmentOrders' => $fulfillmentOrders,
            ]
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->exportService->download($this->resolveTab($request), $request, $request->user());
    }

    public function show(Order $order): View
    {
        $order->load([
            'user:id,name,email,phone',
            'event' => fn ($q) => $q->withTrashed()->select('id', 'nama_event', 'lokasi_booth_ots', 'tanggal_mulai', 'tanggal_berakhir', 'deleted_at'),
            'items',
            'statusLogs' => fn ($query) => $query->with('changedBy:id,name,role')->latest('created_at'),
        ]);

        return view('owner.orders.show', [
            'order' => $order,
            'paymentStatusLabels' => ReportQueryService::paymentStatusLabels(),
            'orderStatusLabels' => ReportQueryService::orderStatusLabels(),
            'fulfillmentMethodLabels' => ReportQueryService::fulfillmentMethodLabels(),
        ]);
    }

    private function resolveTab(Request $request): string
    {
        $tab = (string) $request->query('tab', 'sales');

        return in_array($tab, ReportQueryService::OWNER_TABS, true) ? $tab : 'sales';
    }
}
