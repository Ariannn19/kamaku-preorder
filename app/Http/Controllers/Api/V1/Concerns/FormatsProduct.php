<?php

namespace App\Http\Controllers\Api\V1\Concerns;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantDetail;
use Illuminate\Support\Collection;

trait FormatsProduct
{
    protected function formatProduct(Product $product): array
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

    protected function resolveActivePrice(ProductVariantDetail $detail): int
    {
        return $detail->has_promo ? (int) $detail->harga_promo : (int) $detail->harga_asli;
    }

    protected function resolveStorageUrl(?string $path): ?string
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