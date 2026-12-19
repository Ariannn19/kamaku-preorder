<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariantDetail;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Ringkasan Metrik Operasional Pesanan & Produk
        $stats = [
            'perlu_diproduksi' => Order::where('order_status', 'diproduksi')->count(),
            'siap_diambil_ots' => Order::where('order_status', 'siap_diambil')->count(),
            'menunggu_pembayaran' => Order::where('order_status', 'menunggu_pembayaran')->count(),
            'dalam_pengiriman' => Order::where('order_status', 'dikirim')->count(),
        ];

        $activeProductsCount = Product::with([
            'event',
            'variants' => fn ($query) => $query->where('is_active', true)->with([
                'details' => fn ($detailQuery) => $detailQuery->where('is_active', true),
            ]),
        ])
            ->where('status_katalog', '!=', 'diarsipkan')
            ->get()
            ->filter(fn (Product $product): bool => $product->po_status === 'open')
            ->count();

        // 2. Antrean Pesanan yang Perlu Diproses Admin (Diproduksi & Siap Diambil OTS)
        $actionableOrders = Order::with(['user', 'event', 'items'])
            ->whereIn('order_status', ['diproduksi', 'siap_diambil'])
            ->orderByRaw("CASE WHEN order_status = 'siap_diambil' THEN 0 ELSE 1 END")
            ->oldest()
            ->take(6)
            ->get();

        // 3. Pantauan Detail Produk PO dengan Pemakaian Stok Tertinggi (Hampir Penuh / Habis)
        $criticalVariants = ProductVariantDetail::where('is_active', true)
            ->with(['variant.product.event'])
            ->whereNotNull('quantity')
            ->where('quantity', '>', 0)
            ->whereHas('variant', function ($query): void {
                $query->where('is_active', true)
                    ->whereHas('product', function ($productQuery): void {
                        $productQuery->where('status_katalog', '!=', 'diarsipkan')
                            ->where('is_po_open', true);
                    });
            })
            ->orderByRaw('(quantity_terpakai / quantity) DESC')
            ->orderByDesc('quantity_terpakai')
            ->take(6)
            ->get();
        // 4. Event Sedang Berlangsung atau Terdekat
        $upcomingEvents = Event::withCount('products')
            ->whereDate('tanggal_berakhir', '>=', now()->toDateString())
            ->orderBy('tanggal_mulai')
            ->take(3)
            ->get();

        return view('admin.dashboard', compact(
            'stats',
            'activeProductsCount',
            'actionableOrders',
            'criticalVariants',
            'upcomingEvents'
        ));
    }
}
