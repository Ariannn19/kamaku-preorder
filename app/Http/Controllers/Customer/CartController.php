<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(): View
    {
        $rawCart = session('cart', []);
        $syncedCart = [];
        $warnings = [];

        if (! empty($rawCart)) {
            $variants = ProductVariant::with('product.event')
                ->whereIn('id', array_keys($rawCart))
                ->get()
                ->keyBy('id');

            foreach ($rawCart as $variantId => $item) {
                $variant = $variants->get((int) $variantId);
                $product = $variant?->product;

                if (! $variant || ! $product || $product->po_status !== 'open') {
                    $nama = $item['nama_produk'] ?? 'Produk';
                    $warnings[] = "{$nama} dihapus dari keranjang karena periode pre-order sudah ditutup atau produk tidak tersedia.";

                    continue;
                }

                $maxQty = $this->resolveMaxAllowedQty($product, $variant);
                if ($maxQty <= 0) {
                    $warnings[] = "{$product->nama_produk} ({$variant->warna} / {$variant->ukuran}) dihapus karena kuota PO sudah habis.";

                    continue;
                }

                $currentQty = max(1, (int) ($item['qty'] ?? 1));
                if ($currentQty > $maxQty) {
                    $currentQty = $maxQty;
                    $warnings[] = "Jumlah {$product->nama_produk} ({$variant->warna} / {$variant->ukuran}) disesuaikan ke sisa kuota/batas maksimal ({$maxQty} pcs).";
                }

                $syncedCart[$variant->id] = [
                    'variant_id' => $variant->id,
                    'product_id' => $product->id,
                    'nama_produk' => $product->nama_produk,
                    'warna' => $variant->warna ?? '-',
                    'ukuran' => $variant->ukuran ?? '-',
                    'harga_satuan' => (float) $variant->harga_aktif,
                    'qty' => $currentQty,
                    'max_qty' => $maxQty,
                    'gambar' => $product->foto_produk,
                    'event_nama' => $product->event?->nama_event,
                ];
            }

            session(['cart' => $syncedCart]);
        }

        if (! empty($warnings) && ! session()->has('error')) {
            session()->flash('error', implode(' ', $warnings));
        }

        return view('customer.checkout.cart', [
            'cartItems' => $syncedCart,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $variantId = (int) $request->input('product_variant_id', $request->input('variant_id'));
        $request->merge(['product_variant_id' => $variantId]);

        $validated = $request->validate([
            'product_variant_id' => ['required', 'integer', 'exists:product_variants,id'],
            'qty' => ['nullable', 'integer', 'min:1'],
        ]);

        $qtyToAdd = max(1, (int) ($validated['qty'] ?? 1));
        $variant = ProductVariant::with('product.event')->findOrFail($validated['product_variant_id']);
        $product = $variant->product;

        if (! $product || $product->po_status !== 'open') {
            $pesanStatus = $product?->po_status === 'coming_soon'
                ? 'Periode pre-order produk ini belum dibuka.'
                : 'Periode pre-order produk ini sudah ditutup.';

            return back()->with('error', $pesanStatus);
        }

        $maxQty = $this->resolveMaxAllowedQty($product, $variant);
        if ($maxQty <= 0) {
            return back()->with('error', 'Kuota pre-order untuk varian warna dan ukuran ini sudah habis.');
        }

        $cart = session('cart', []);
        $existingQty = (int) ($cart[$variant->id]['qty'] ?? 0);
        $totalRequested = $existingQty + $qtyToAdd;

        if ($totalRequested > $maxQty) {
            $sisaBolehTambah = max(0, $maxQty - $existingQty);
            $pesanBatas = $sisaBolehTambah > 0
                ? "Jumlah melebihi batas maksimal ({$maxQty} pcs). Kamu hanya dapat menambah {$sisaBolehTambah} pcs lagi."
                : "Jumlah di keranjang sudah mencapai batas maksimal ({$maxQty} pcs) untuk varian ini.";

            return back()->with('error', $pesanBatas);
        }

        $cart[$variant->id] = [
            'variant_id' => $variant->id,
            'product_id' => $product->id,
            'nama_produk' => $product->nama_produk,
            'warna' => $variant->warna ?? '-',
            'ukuran' => $variant->ukuran ?? '-',
            'harga_satuan' => (float) $variant->harga_aktif,
            'qty' => $totalRequested,
            'max_qty' => $maxQty,
            'gambar' => $product->foto_produk,
            'event_nama' => $product->event?->nama_event,
        ];

        session(['cart' => $cart]);

        return redirect()->route('customer.cart.index')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, int $variant): RedirectResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $cart = session('cart', []);
        if (! isset($cart[$variant])) {
            return redirect()->route('customer.cart.index')
                ->with('error', 'Item tidak ditemukan di keranjang.');
        }

        $variantModel = ProductVariant::with('product.event')->find($variant);
        $product = $variantModel?->product;

        if (! $variantModel || ! $product || $product->po_status !== 'open') {
            unset($cart[$variant]);
            session(['cart' => $cart]);

            return redirect()->route('customer.cart.index')
                ->with('error', 'Item dihapus karena periode pre-order produk sudah ditutup.');
        }

        $maxQty = $this->resolveMaxAllowedQty($product, $variantModel);
        if ($maxQty <= 0) {
            unset($cart[$variant]);
            session(['cart' => $cart]);

            return redirect()->route('customer.cart.index')
                ->with('error', 'Item dihapus karena kuota pre-order untuk varian ini sudah habis.');
        }

        $requestedQty = (int) $validated['qty'];
        if ($requestedQty > $maxQty) {
            $cart[$variant]['qty'] = $maxQty;
            $cart[$variant]['max_qty'] = $maxQty;
            $cart[$variant]['harga_satuan'] = (float) $variantModel->harga_aktif;
            session(['cart' => $cart]);

            return redirect()->route('customer.cart.index')
                ->with('error', "Jumlah disesuaikan ke batas maksimal yang tersedia ({$maxQty} pcs).");
        }

        $cart[$variant]['qty'] = $requestedQty;
        $cart[$variant]['max_qty'] = $maxQty;
        $cart[$variant]['harga_satuan'] = (float) $variantModel->harga_aktif;
        session(['cart' => $cart]);

        return redirect()->route('customer.cart.index')
            ->with('success', 'Jumlah produk di keranjang diperbarui.');
    }

    public function destroy(int $variant): RedirectResponse
    {
        $cart = session('cart', []);
        unset($cart[$variant]);
        session(['cart' => $cart]);

        return redirect()->route('customer.cart.index')
            ->with('success', 'Produk dihapus dari keranjang.');
    }

    private function resolveMaxAllowedQty(Product $product, ProductVariant $variant): int
    {
        $sisaKuota = $variant->sisa_kuota;
        $batasOrder = ($product->maks_qty_per_order !== null && $product->maks_qty_per_order > 0)
            ? (int) $product->maks_qty_per_order
            : null;

        return match (true) {
            $batasOrder !== null && $sisaKuota !== null => min($batasOrder, $sisaKuota),
            $batasOrder !== null => $batasOrder,
            $sisaKuota !== null => $sisaKuota,
            default => 99,
        };
    }
}
