<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Collection;

class HomeController extends Controller
{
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

    private function formatProduct(Product $product): array
    {
        /** @var Collection<int, ProductVariantDetail> $activeDetails */
        $activeDetails = $product->variants
            ->where('is_active', true)
            ->flatMap(fn (ProductVariant $variant) => $variant->details->where('is_active', true))
            ->values();

        $sortedByPrice = $activeDetails
            ->sortBy(fn (ProductVariantDetail $detail) => $this->resolveActivePrice($detail))
            ->values();

        $cheapestDetail = $sortedByPrice->first();
        $highestDetail = $sortedByPrice->last();

        return [
            'id' => $product->id,
            'nama_produk' => $product->nama_produk,
            'tagline' => $product->tagline,
            'estimasi_produksi' => $product->estimasi_produksi,
            'foto_produk_url' => $this->resolveStorageUrl($product->foto_produk),
            'is_general' => $product->is_general,
            'po_status' => $product->po_status,
            'is_ots_available' => $product->is_ots_available,
            'tanggal_buka_efektif' => $product->tanggal_buka_efektif?->toISOString(),
            'tanggal_tutup_efektif' => $product->tanggal_tutup_efektif?->toISOString(),
            'min_price' => $cheapestDetail ? $this->resolveActivePrice($cheapestDetail) : null,
            'max_price' => $highestDetail ? $this->resolveActivePrice($highestDetail) : null,
            'min_price_original' => ($cheapestDetail && $cheapestDetail->has_promo)
                ? $cheapestDetail->harga_asli
                : null,
            'has_promo' => $activeDetails->contains(fn (ProductVariantDetail $detail) => $detail->has_promo),
            'has_available_stock' => $activeDetails->contains(fn (ProductVariantDetail $detail) => $detail->is_available),
            'event' => $product->event ? [
                'id' => $product->event->id,
                'nama_event' => $product->event->nama_event,
                'lokasi_booth_ots' => $product->event->lokasi_booth_ots,
                'tanggal_mulai' => $product->event->tanggal_mulai?->toISOString(),
                'tanggal_berakhir' => $product->event->tanggal_berakhir?->toISOString(),
                'is_ots_available' => $product->event->is_ots_available,
            ] : null,
            'categories' => $product->categories
                ->map(fn ($category) => [
                    'id' => $category->id,
                    'nama_kategori' => $category->nama_kategori,
                    'slug' => $category->slug,
                ])
                ->values(),
        ];
    }

    private function resolveActivePrice(ProductVariantDetail $detail): int
    {
        return $detail->has_promo ? (int) $detail->harga_promo : (int) $detail->harga_asli;
    }

    private function resolveStorageUrl(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        $normalized = ltrim($path, '/');
        if (str_starts_with($normalized, 'storage/')) {
            $normalized = substr($normalized, 8);
        }

        return url('storage/'.$normalized);
    }
}