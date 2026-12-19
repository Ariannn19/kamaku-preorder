<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\FormatsProduct;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    use FormatsProduct;

    public function index(): JsonResponse
    {
        $products = Product::query()
            ->with(['event', 'categories', 'variants.details'])
            ->where('status_katalog', 'aktif')
            ->latest()
            ->take(8)
            ->get();

        $banners = Event::query()
            ->where('is_po_open', true)
            ->whereNotNull('banner_event')
            ->where('banner_event', '!=', '')
            ->where(function ($query): void {
                $query->whereNull('tanggal_berakhir')
                    ->orWhere('tanggal_berakhir', '>=', now());
            })
            ->orderBy('tanggal_mulai')
            ->get()
            ->map(fn (Event $event) => [
                'id' => $event->id,
                'nama_event' => $event->nama_event,
                'deskripsi' => $event->deskripsi,
                'banner_url' => $this->resolveStorageUrl($event->banner_event),
                'lokasi_booth_ots' => $event->lokasi_booth_ots,
                'tanggal_mulai' => $event->tanggal_mulai?->toISOString(),
                'tanggal_berakhir' => $event->tanggal_berakhir?->toISOString(),
                'is_active' => $event->is_active,
                'is_ots_available' => $event->is_ots_available,
            ])
            ->values();

        $featuredProducts = $products
            ->map(fn (Product $product) => $this->formatProduct($product))
            ->values();

        return response()->json([
            'banners' => $banners,
            'featured_products' => $featuredProducts,
        ]);
    }
}