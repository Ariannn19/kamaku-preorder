<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreProductRequest;
use App\Models\Category;
use App\Models\Event;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $products = Product::with(['event', 'categories', 'variants'])
            ->when($request->filled('q'), function ($query) use ($request) {
                $query->where('nama_produk', 'like', '%'.$request->q.'%');
            })
            ->when($request->filled('status'), function ($query) use ($request) {
                $query->where('status_katalog', $request->status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return view('admin.products.index', compact('products'));
    }

    public function create(): View
    {
        $events = Event::orderBy('tanggal_mulai', 'desc')->get();
        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.products.create', compact('events', 'categories'));
    }

    public function store(StoreProductRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $data = $request->safe()->except(['categories', 'variants', 'foto_produk', 'size_chart']);

            if ($request->hasFile('foto_produk')) {
                $data['foto_produk'] = $request->file('foto_produk')->store('products', 'public');
            }

            if ($request->hasFile('size_chart')) {
                $data['size_chart'] = $request->file('size_chart')->store('products/size-charts', 'public');
            }

            $data['is_po_closed_manual'] = false;

            $product = Product::create($data);
            $product->categories()->sync($request->input('categories', []));

            foreach ($request->input('variants', []) as $variant) {
                $product->variants()->create([
                    'warna' => trim($variant['warna']),
                    'ukuran' => trim($variant['ukuran']),
                    'kuota_po' => ($variant['kuota_po'] ?? '') !== '' ? $variant['kuota_po'] : null,
                    'kuota_terpakai' => 0,
                    'harga_normal' => $variant['harga_normal'],
                    'harga_diskon' => ($variant['harga_diskon'] ?? '') !== '' ? $variant['harga_diskon'] : null,
                ]);
            }
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Katalog produk Full Pre-Order berhasil ditambahkan.');
    }

    public function edit(Product $product): View
    {
        $product->load(['categories', 'variants']);
        $events = Event::orderBy('tanggal_mulai', 'desc')->get();
        $categories = Category::orderBy('nama_kategori')->get();

        return view('admin.products.edit', compact('product', 'events', 'categories'));
    }

    public function update(StoreProductRequest $request, Product $product): RedirectResponse
    {
        DB::transaction(function () use ($request, $product) {
            $data = $request->safe()->except(['categories', 'variants', 'foto_produk', 'size_chart']);

            if ($request->hasFile('foto_produk')) {
                if ($product->foto_produk) {
                    Storage::disk('public')->delete($product->foto_produk);
                }
                $data['foto_produk'] = $request->file('foto_produk')->store('products', 'public');
            }

            if ($request->hasFile('size_chart')) {
                if ($product->size_chart) {
                    Storage::disk('public')->delete($product->size_chart);
                }
                $data['size_chart'] = $request->file('size_chart')->store('products/size-charts', 'public');
            }

            $product->update($data);
            $product->categories()->sync($request->input('categories', []));

            $keptIds = [];
            foreach ($request->input('variants', []) as $variantData) {
                $payload = [
                    'warna' => trim($variantData['warna']),
                    'ukuran' => trim($variantData['ukuran']),
                    'kuota_po' => ($variantData['kuota_po'] ?? '') !== '' ? $variantData['kuota_po'] : null,
                    'harga_normal' => $variantData['harga_normal'],
                    'harga_diskon' => ($variantData['harga_diskon'] ?? '') !== '' ? $variantData['harga_diskon'] : null,
                ];

                if (! empty($variantData['id'])) {
                    $variant = $product->variants()->findOrFail($variantData['id']);
                    $variant->update($payload);
                    $keptIds[] = $variant->id;
                } else {
                    $payload['kuota_terpakai'] = 0;
                    $newVariant = $product->variants()->create($payload);
                    $keptIds[] = $newVariant->id;
                }
            }

            // Hapus varian yang dihapus dari form hanya jika belum pernah dipesan
            $product->variants()
                ->whereNotIn('id', $keptIds)
                ->where('kuota_terpakai', 0)
                ->doesntHave('orderItems')
                ->delete();
        });

        return redirect()->route('admin.products.index')
            ->with('success', 'Katalog produk berhasil diperbarui.');
    }

    // T-05: Tutup atau buka kembali sesi PO secara manual (BR-01, BR-02)
    public function toggleCloseManual(Product $product): RedirectResponse
    {
        $product->update([
            'is_po_closed_manual' => ! $product->is_po_closed_manual,
        ]);

        $message = $product->is_po_closed_manual
            ? 'Sesi PO ditutup secara manual (PO Closed).'
            : 'Penutupan manual PO dibuka kembali.';

        return back()->with('success', $message);
    }

    // T-05: Arsipkan atau aktifkan kembali katalog (FR-05, BR-02)
    public function archive(Product $product): RedirectResponse
    {
        $newStatus = $product->status_katalog === 'aktif' ? 'diarsipkan' : 'aktif';
        $product->update(['status_katalog' => $newStatus]);

        return back()->with('success', "Status katalog diubah menjadi {$newStatus}.");
    }

    // T-05: Duplikat katalog ke batch baru dengan reset kuota_terpakai = 0 (AC-08)
    public function duplicate(Product $product): RedirectResponse
    {
        $newProduct = DB::transaction(function () use ($product) {
            $product->load(['categories', 'variants']);

            $copy = $product->replicate();
            $copy->nama_produk = $product->nama_produk.' (Batch Baru)';
            $copy->tanggal_buka_po = null;
            $copy->tanggal_tutup_po = null;
            $copy->is_po_closed_manual = false;
            $copy->status_katalog = 'aktif';
            $copy->save();

            $copy->categories()->sync($product->categories->pluck('id')->toArray());

            foreach ($product->variants as $variant) {
                $copy->variants()->create([
                    'warna' => $variant->warna,
                    'ukuran' => $variant->ukuran,
                    'kuota_po' => $variant->kuota_po,
                    'kuota_terpakai' => 0,
                    'harga_normal' => $variant->harga_normal,
                    'harga_diskon' => $variant->harga_diskon,
                ]);
            }

            return $copy;
        });

        return redirect()->route('admin.products.edit', $newProduct)
            ->with('success', 'Katalog berhasil diduplikasi ke batch baru (kuota terpakai direset ke 0). Silakan atur jadwal PO baru.');
    }

    // T-05: Soft Delete katalog tanpa menghapus riwayat transaksi (AC-09)
    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return redirect()->route('admin.products.index')
            ->with('success', 'Katalog berhasil dihapus (soft delete) tanpa menghilangkan riwayat transaksi.');
    }
}
