<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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

        $productionRows = collect();
        $fulfillmentOrders = collect();

        if ($tab === 'production') {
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

        return view('admin.reports.index', array_merge(
            $this->queryService->getFilterOptions(),
            [
                'tab' => $tab,
                'allowedTabs' => ReportQueryService::ADMIN_TABS,
                'reportRoute' => 'admin.reports.index',
                'exportRoute' => 'admin.reports.export',
                'orderShowRoute' => 'admin.orders.show',
                'salesSummary' => null,
                'salesOrders' => collect(),
                'productionRows' => $productionRows,
                'fulfillmentOrders' => $fulfillmentOrders,
            ]
        ));
    }

    public function export(Request $request): StreamedResponse
    {
        return $this->exportService->download($this->resolveTab($request), $request, $request->user());
    }

    private function resolveTab(Request $request): string
    {
        $tab = (string) $request->query('tab', 'production');

        if ($tab === 'sales') {
            abort(403, 'Laporan penjualan & omzet hanya dapat diakses oleh Owner.');
        }

        return in_array($tab, ReportQueryService::ADMIN_TABS, true) ? $tab : 'production';
    }
}
