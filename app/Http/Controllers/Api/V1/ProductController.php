<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Api\V1\Concerns\FormatsProduct;
use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductVariantDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use FormatsProduct;

    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with(['event', 'categories', 'variants.details'])
            ->where('status_katalog', 'aktif');

        $selectedEvent = null;
        $tipeAktif = '';

        $eventRaw = $request->input('event');
        $eventParam = is_scalar($eventRaw) ? trim((string) $eventRaw) : '';
        $tipeRaw = $request->input('tipe');
        $tipeParam = is_scalar($tipeRaw) ? trim((string) $tipeRaw) : '';
        $kategoriRaw = $request->input('kategori');
        $kategoriParam = is_scalar($kategoriRaw) ? trim((string) $kategoriRaw) : '';
        $urutkanRaw = $request->input('urutkan');
        $urutkanParam = is_scalar($urutkanRaw) ? trim((string) $urutkanRaw) : '';

        if ($eventParam === 'general') {
            $tipeAktif = 'general';
            $query->whereNull('event_id');
        } elseif ($eventParam !== '' && ctype_digit($eventParam)) {
            $selectedEvent = Event::find((int) $eventParam);
            $tipeAktif = 'event';
            $query->where('event_id', (int) $eventParam);
        } elseif ($eventParam !== '') {
            $query->whereRaw('1 = 0');
        } elseif ($tipeParam === 'event') {
            $tipeAktif = 'event';
            $query->whereNotNull('event_id');
        } elseif ($tipeParam === 'general') {
            $tipeAktif = 'general';
            $query->whereNull('event_id');
        }

        if ($kategoriParam !== '') {
            $query->whereHas('categories', function ($q) use ($kategoriParam): void {
                $q->where('slug', $kategoriParam);
            });
        }

        $activePriceExpr = 'CASE WHEN product_variant_details.harga_promo IS NOT NULL AND product_variant_details.harga_promo < product_variant_details.harga_asli THEN product_variant_details.harga_promo ELSE product_variant_details.harga_asli END';

        if ($urutkanParam === 'harga_terendah') {
            $minPriceSub = ProductVariantDetail::selectRaw("MIN({$activePriceExpr})")
                ->join('product_variants', 'product_variants.id', '=', 'product_variant_details.product_variant_id')
                ->whereColumn('product_variants.product_id', 'products.id')
                ->where('product_variants.is_active', true)
                ->where('product_variant_details.is_active', true);

            $query->select('products.*')
                ->addSelect(['min_harga_aktif' => $minPriceSub])
                ->orderByRaw('min_harga_aktif IS NULL ASC')
                ->orderBy('min_harga_aktif', 'asc');
        } elseif ($urutkanParam === 'harga_tertinggi') {
            $maxPriceSub = ProductVariantDetail::selectRaw("MAX({$activePriceExpr})")
                ->join('product_variants', 'product_variants.id', '=', 'product_variant_details.product_variant_id')
                ->whereColumn('product_variants.product_id', 'products.id')
                ->where('product_variants.is_active', true)
                ->where('product_variant_details.is_active', true);

            $query->select('products.*')
                ->addSelect(['max_harga_aktif' => $maxPriceSub])
                ->orderByRaw('max_harga_aktif IS NULL ASC')
                ->orderBy('max_harga_aktif', 'desc');
        } else {
            $query->latest();
        }

        $products = $query->paginate(8)->withQueryString();

        return response()->json([
            'data' => $products->getCollection()
                ->map(fn (Product $product) => $this->formatProduct($product))
                ->values(),
            'meta' => [
                'current_page' => $products->currentPage(),
                'last_page' => $products->lastPage(),
                'per_page' => $products->perPage(),
                'total' => $products->total(),
                'from' => $products->firstItem(),
                'to' => $products->lastItem(),
            ],
            'filters' => [
                'tipe_aktif' => $tipeAktif,
                'selected_event' => $selectedEvent ? [
                    'id' => $selectedEvent->id,
                    'nama_event' => $selectedEvent->nama_event,
                    'deskripsi' => $selectedEvent->deskripsi,
                    'banner_url' => $this->resolveStorageUrl($selectedEvent->banner_event),
                    'lokasi_booth_ots' => $selectedEvent->lokasi_booth_ots,
                    'tanggal_mulai' => $selectedEvent->tanggal_mulai?->toISOString(),
                    'tanggal_berakhir' => $selectedEvent->tanggal_berakhir?->toISOString(),
                    'is_active' => $selectedEvent->is_active,
                    'is_ots_available' => $selectedEvent->is_ots_available,
                ] : null,
                'categories' => Category::query()
                    ->orderBy('nama_kategori')
                    ->get()
                    ->map(fn (Category $category) => [
                        'id' => $category->id,
                        'nama_kategori' => $category->nama_kategori,
                        'slug' => $category->slug,
                    ])
                    ->values(),
                'events' => Event::query()
                    ->orderByDesc('tanggal_mulai')
                    ->get()
                    ->map(fn (Event $event) => [
                        'id' => $event->id,
                        'nama_event' => $event->nama_event,
                        'tanggal_mulai' => $event->tanggal_mulai?->toISOString(),
                        'tanggal_berakhir' => $event->tanggal_berakhir?->toISOString(),
                        'is_active' => $event->is_active,
                    ])
                    ->values(),
            ],
        ]);
    }
}