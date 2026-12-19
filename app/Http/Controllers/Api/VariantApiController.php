<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\ProductVariantDetail;
use Illuminate\Http\JsonResponse;

class VariantApiController extends Controller
{
    public function show(Product $product, ProductVariant $variant): JsonResponse
    {
        if ($product->status_katalog === 'diarsipkan' || $variant->product_id !== $product->id || ! $variant->is_active) {
            return response()->json(['message' => 'Varian tidak ditemukan atau sudah tidak aktif pada produk ini.'], 404);
        }

        $isPoOpen = $product->po_status === 'open';
        $maksPerOrder = ((int) ($product->maks_qty_per_order ?? 0)) > 0
            ? (int) $product->maks_qty_per_order
            : null;

        $details = $variant->activeDetails()
            ->orderBy('id')
            ->get()
            ->map(function (ProductVariantDetail $detail) use ($isPoOpen, $maksPerOrder): array {
                $hargaAsli = (int) $detail->harga_asli;
                $hargaPromo = $detail->harga_promo !== null ? (int) $detail->harga_promo : null;
                $hasDiscount = $hargaPromo !== null && $hargaPromo < $hargaAsli;
                $hargaAktif = $hasDiscount ? $hargaPromo : $hargaAsli;

                $sisaQty = $detail->quantity !== null
                    ? max(0, (int) $detail->quantity - (int) $detail->quantity_terpakai)
                    : null;
                $isAvailable = $sisaQty === null || $sisaQty > 0;

                $maxQty = match (true) {
                    ! $isAvailable => 0,
                    $maksPerOrder !== null && $sisaQty !== null => max(1, min($maksPerOrder, $sisaQty)),
                    $maksPerOrder !== null => $maksPerOrder,
                    $sisaQty !== null => max(1, $sisaQty),
                    default => 99,
                };

                return [
                    'id' => $detail->id,
                    'spesifikasi' => $detail->spesifikasi,
                    'harga_asli' => $hargaAsli,
                    'harga_promo' => $hargaPromo,
                    'harga_aktif' => $hargaAktif,
                    'harga_asli_format' => 'Rp '.number_format($hargaAsli, 0, ',', '.'),
                    'harga_promo_format' => $hargaPromo !== null ? 'Rp '.number_format($hargaPromo, 0, ',', '.') : null,
                    'harga_aktif_format' => 'Rp '.number_format($hargaAktif, 0, ',', '.'),
                    'has_discount' => $hasDiscount,
                    'berat_gram' => (int) $detail->berat_gram,
                    'is_unlimited' => $detail->quantity === null,
                    'is_available' => $isAvailable,
                    'status_label' => $isAvailable ? 'Tersedia' : 'Stok Habis',
                    'can_order' => $isPoOpen && $isAvailable,
                    'max_qty' => $maxQty,
                ];
            })
            ->values();

        return response()->json([
            'id' => $variant->id,
            'product_id' => $product->id,
            'nama_varian' => $variant->nama_varian,
            'foto_varian' => $variant->foto_varian,
            'po_status' => $product->po_status,
            'is_po_open' => $isPoOpen,
            'is_available' => $details->contains('is_available', true),
            'details' => $details,
        ]);
    }
}