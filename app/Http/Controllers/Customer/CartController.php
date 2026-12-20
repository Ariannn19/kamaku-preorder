<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\ProductVariantDetail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function index(Request $request): View
    {
        $userId = $request->user()->id;
        $cartRows = CartItem::with('variantDetail.variant.product.event')
            ->where('user_id', $userId)
            ->orderBy('id')
            ->get();

        $syncedCart = [];
        $warnings = [];

        foreach ($cartRows as $cartRow) {
            $detail = $cartRow->variantDetail;
            $variant = $detail?->variant;
            $product = $variant?->product;

            if (
                ! $detail
                || ! $variant
                || ! $product
                || ! $detail->is_active
                || ! $variant->is_active
                || $product->status_katalog !== 'aktif'
                || $product->po_status !== 'open'
            ) {
                $nama = $product?->nama_produk ?? 'Produk';
                $cartRow->delete();
                $warnings[] = "{$nama} dihapus dari keranjang karena varian tidak tersedia atau periode pre-order sudah ditutup.";

                continue;
            }

            $maxQty = $this->resolveMaxAllowedQty($product, $detail);
            if ($maxQty <= 0) {
                $cartRow->delete();
                $warnings[] = "{$product->nama_produk} ({$variant->nama_varian} / {$detail->spesifikasi}) dihapus karena stok PO sudah habis.";

                continue;
            }

            $currentQty = max(1, (int) $cartRow->qty);
            if ($currentQty > $maxQty) {
                $currentQty = $maxQty;
                $cartRow->update(['qty' => $maxQty]);
                $warnings[] = "Jumlah {$product->nama_produk} ({$variant->nama_varian} / {$detail->spesifikasi}) disesuaikan ke sisa stok/batas maksimal ({$maxQty} pcs).";
            }

            $syncedCart[$detail->id] = $this->formatCartItem($product, $detail, $currentQty, $maxQty);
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
        $validated = $request->validate([
            'product_variant_detail_id' => ['required', 'integer', 'exists:product_variant_details,id'],
            'qty' => ['nullable', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;
        $qtyToAdd = max(1, (int) ($validated['qty'] ?? 1));
        $detail = ProductVariantDetail::with('variant.product.event')
            ->findOrFail($validated['product_variant_detail_id']);
        $variant = $detail->variant;
        $product = $variant?->product;

        if (! $variant || ! $product || ! $detail->is_active || ! $variant->is_active) {
            return back()->with('error', 'Varian atau spesifikasi produk ini sudah tidak tersedia.');
        }

        if ($product->status_katalog !== 'aktif' || $product->po_status !== 'open') {
            $pesanStatus = $product->po_status === 'coming_soon'
                ? 'Periode pre-order produk ini belum dibuka.'
                : 'Periode pre-order produk ini sudah ditutup.';

            return back()->with('error', $pesanStatus);
        }

        $maxQty = $this->resolveMaxAllowedQty($product, $detail);
        if ($maxQty <= 0) {
            return back()->with('error', 'Stok pre-order untuk varian dan spesifikasi ini sudah habis.');
        }

        $existingItem = CartItem::where('user_id', $userId)
            ->where('product_variant_detail_id', $detail->id)
            ->first();

        $existingQty = (int) ($existingItem?->qty ?? 0);
        $totalRequested = $existingQty + $qtyToAdd;

        if ($totalRequested > $maxQty) {
            $sisaBolehTambah = max(0, $maxQty - $existingQty);
            $pesanBatas = $sisaBolehTambah > 0
                ? "Jumlah melebihi batas maksimal ({$maxQty} pcs). Kamu hanya dapat menambah {$sisaBolehTambah} pcs lagi."
                : "Jumlah di keranjang sudah mencapai batas maksimal ({$maxQty} pcs) untuk varian ini.";

            return back()->with('error', $pesanBatas);
        }

        CartItem::updateOrCreate(
            [
                'user_id' => $userId,
                'product_variant_detail_id' => $detail->id,
            ],
            [
                'qty' => $totalRequested,
            ]
        );

        return redirect()->route('customer.cart.index')
            ->with('success', 'Produk berhasil ditambahkan ke keranjang.');
    }

    public function update(Request $request, int $detail): RedirectResponse|JsonResponse
    {
        $validated = $request->validate([
            'qty' => ['required', 'integer', 'min:1'],
        ]);

        $userId = $request->user()->id;
        $cartRow = CartItem::where('user_id', $userId)
            ->where('product_variant_detail_id', $detail)
            ->first();

        if (! $cartRow) {
            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'deleted' => true,
                    'message' => 'Item tidak ditemukan di keranjang.',
                ], 404);
            }

            return redirect()->route('customer.cart.index')
                ->with('error', 'Item tidak ditemukan di keranjang.');
        }

        $detailModel = ProductVariantDetail::with('variant.product.event')->find($detail);
        $variant = $detailModel?->variant;
        $product = $variant?->product;

        if (
            ! $detailModel
            || ! $variant
            || ! $product
            || ! $detailModel->is_active
            || ! $variant->is_active
            || $product->status_katalog !== 'aktif'
            || $product->po_status !== 'open'
        ) {
            $cartRow->delete();

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'deleted' => true,
                    'message' => 'Item dihapus karena varian tidak tersedia atau periode pre-order produk sudah ditutup.',
                ], 422);
            }

            return redirect()->route('customer.cart.index')
                ->with('error', 'Item dihapus karena varian tidak tersedia atau periode pre-order produk sudah ditutup.');
        }

        $maxQty = $this->resolveMaxAllowedQty($product, $detailModel);
        if ($maxQty <= 0) {
            $cartRow->delete();

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => false,
                    'deleted' => true,
                    'message' => 'Item dihapus karena stok pre-order untuk varian ini sudah habis.',
                ], 422);
            }

            return redirect()->route('customer.cart.index')
                ->with('error', 'Item dihapus karena stok pre-order untuk varian ini sudah habis.');
        }

        $requestedQty = (int) $validated['qty'];
        if ($requestedQty > $maxQty) {
            $cartRow->update(['qty' => $maxQty]);

            if ($request->expectsJson()) {
                return response()->json([
                    'ok' => true,
                    'adjusted' => true,
                    'qty' => $maxQty,
                    'max_qty' => $maxQty,
                    'berat_gram' => (int) $detailModel->berat_gram,
                    'message' => "Jumlah disesuaikan ke batas maksimal yang tersedia ({$maxQty} pcs).",
                ]);
            }

            return redirect()->route('customer.cart.index')
                ->with('error', "Jumlah disesuaikan ke batas maksimal yang tersedia ({$maxQty} pcs).");
        }

        $cartRow->update(['qty' => $requestedQty]);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'qty' => $requestedQty,
                'max_qty' => $maxQty,
                'berat_gram' => (int) $detailModel->berat_gram,
            ]);
        }

        return redirect()->route('customer.cart.index');
    }

    public function destroy(Request $request, int $detail): RedirectResponse
    {
        CartItem::where('user_id', $request->user()->id)
            ->where('product_variant_detail_id', $detail)
            ->delete();

        return redirect()->route('customer.cart.index')
            ->with('success', 'Produk dihapus dari keranjang.');
    }

    /**
     * @return array<string, mixed>
     */
    private function formatCartItem(Product $product, ProductVariantDetail $detail, int $qty, int $maxQty): array
    {
        $variant = $detail->variant;
        $hargaAsli = (int) $detail->harga_asli;
        $hargaSatuan = ($detail->harga_promo !== null && (int) $detail->harga_promo < $hargaAsli)
            ? (int) $detail->harga_promo
            : $hargaAsli;

        return [
            'detail_id' => $detail->id,
            'variant_id' => $variant->id,
            'product_id' => $product->id,
            'nama_produk' => $product->nama_produk,
            'nama_varian' => $variant->nama_varian,
            'spesifikasi' => $detail->spesifikasi,
            'harga_asli' => $hargaAsli,
            'harga_satuan' => $hargaSatuan,
            'berat_gram' => (int) $detail->berat_gram,
            'qty' => $qty,
            'max_qty' => $maxQty,
            'gambar' => $variant->foto_varian ?? $product->foto_produk,
            'event_nama' => $product->event?->nama_event,
        ];
    }

    private function resolveMaxAllowedQty(Product $product, ProductVariantDetail $detail): int
    {
        $sisaStok = $detail->quantity !== null
            ? max(0, (int) $detail->quantity - (int) $detail->quantity_terpakai)
            : null;

        $batasOrder = ($product->maks_qty_per_order !== null && $product->maks_qty_per_order > 0)
            ? (int) $product->maks_qty_per_order
            : null;

        return match (true) {
            $batasOrder !== null && $sisaStok !== null => min($batasOrder, $sisaStok),
            $batasOrder !== null => $batasOrder,
            $sisaStok !== null => $sisaStok,
            default => 99,
        };
    }
}