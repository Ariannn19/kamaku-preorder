<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use App\Models\ProductVariantDetail;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        $featuredProducts = Product::with(['event', 'categories', 'variants.details'])
            ->where('status_katalog', 'aktif')
            ->latest()
            ->take(8)
            ->get();

        return view('public.home', compact('featuredProducts'));
    }

    public function index(Request $request)
    {
        $query = Product::with(['event', 'categories', 'variants.details'])
            ->where('status_katalog', 'aktif');

        $selectedEvent = null;
        $tipeAktif = '';

        $eventParam = $request->input('event');
        $tipeParam = $request->input('tipe');

        if ($eventParam === 'general') {
            $tipeAktif = 'general';
            $query->whereNull('event_id');
        } elseif ($request->filled('event') && ctype_digit((string) $eventParam)) {
            $selectedEvent = Event::find((int) $eventParam);
            $tipeAktif = 'event';
            $query->where('event_id', (int) $eventParam);
        } elseif ($request->filled('event')) {
            $query->whereRaw('1 = 0');
        } elseif ($tipeParam === 'event') {
            $tipeAktif = 'event';
            $query->whereNotNull('event_id');
        } elseif ($tipeParam === 'general') {
            $tipeAktif = 'general';
            $query->whereNull('event_id');
        }

        if ($request->filled('kategori')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('slug', $request->kategori);
            });
        }

        $activePriceExpr = 'CASE WHEN product_variant_details.harga_promo IS NOT NULL AND product_variant_details.harga_promo < product_variant_details.harga_asli THEN product_variant_details.harga_promo ELSE product_variant_details.harga_asli END';

        if ($request->urutkan === 'harga_terendah') {
            $minPriceSub = ProductVariantDetail::selectRaw("MIN({$activePriceExpr})")
                ->join('product_variants', 'product_variants.id', '=', 'product_variant_details.product_variant_id')
                ->whereColumn('product_variants.product_id', 'products.id')
                ->where('product_variants.is_active', true)
                ->where('product_variant_details.is_active', true);

            $query->select('products.*')
                ->addSelect(['min_harga_aktif' => $minPriceSub])
                ->orderByRaw('min_harga_aktif IS NULL ASC')
                ->orderBy('min_harga_aktif', 'asc');
        } elseif ($request->urutkan === 'harga_tertinggi') {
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
        $categories = Category::all();
        $events = Event::all();

        return view('public.products.index', compact(
            'products',
            'categories',
            'events',
            'selectedEvent',
            'tipeAktif'
        ));
    }

    public function show(Product $product)
    {
        abort_if($product->status_katalog === 'diarsipkan', 404);

        $product->load(['event', 'categories', 'variants.details']);

        return view('public.products.show', compact('product'));
    }
}
