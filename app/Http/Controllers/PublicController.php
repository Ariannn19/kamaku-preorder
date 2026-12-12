<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\Request;

class PublicController extends Controller
{
    public function home()
    {
        $featuredProducts = Product::with('variants')
            ->where('status_katalog', 'aktif')
            ->latest()
            ->take(8)
            ->get();

        return view('public.home', compact('featuredProducts'));
    }

    public function index(Request $request)
    {
        $query = Product::with(['variants', 'categories'])
            ->where('status_katalog', 'aktif');

        $selectedEvent = null;
        if ($request->filled('event')) {
            $selectedEvent = Event::find($request->event);
            $query->where('event_id', $request->event);
        }

        if ($request->filled('kategori')) {
            $query->whereHas('categories', function ($q) use ($request) {
                $q->where('slug', $request->kategori);
            });
        }

        if ($request->urutkan === 'harga_terendah') {
            $query->withMin('variants', 'harga_normal')->orderBy('variants_min_harga_normal', 'asc');
        } elseif ($request->urutkan === 'harga_tertinggi') {
            $query->withMax('variants', 'harga_normal')->orderBy('variants_max_harga_normal', 'desc');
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
            'selectedEvent'
        ));
    }

    public function show(Product $product)
    {
        abort_if($product->status_katalog === 'diarsipkan', 404);

        $product->load(['event', 'categories', 'variants']);

        return view('public.products.show', compact('product'));
    }
}