<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Ringkasan Metrik Operasional Pesanan & Katalog
        $stats = [
            'perlu_diproduksi' => Order::where('order_status', 'diproduksi')->count(),
            'siap_diambil_ots' => Order::where('order_status', 'siap_diambil')->count(),
            'menunggu_pembayaran' => Order::where('order_status', 'menunggu_pembayaran')->count(),
            'dalam_pengiriman' => Order::where('order_status', 'dikirim')->count(),
        ];

        $activeProductsCount = Product::with(['event', 'variants'])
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

        // 3. Pantauan Varian PO dengan Pemakaian Kuota Tertinggi (Hampir Penuh / Habis)
        $criticalVariants = ProductVariant::with('product.event')
            ->whereNotNull('kuota_po')
            ->where('kuota_po', '>', 0)
            ->whereHas('product', function ($query): void {
                $query->where('status_katalog', '!=', 'diarsipkan')
                    ->where('is_po_closed_manual', false);
            })
            ->orderByRaw('(kuota_terpakai / kuota_po) DESC')
            ->orderByDesc('kuota_terpakai')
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
