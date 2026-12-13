<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\JsonResponse;

class VariantApiController extends Controller
{
    public function show(Product $product, ProductVariant $variant): JsonResponse
    {
        if ($variant->product_id !== $product->id) {
            return response()->json(['message' => 'Varian tidak ditemukan pada produk ini.'], 404);
        }

        $sisaKuota = $variant->sisa_kuota; // null = kuota tidak dibatasi
        $isAvailable = $sisaKuota === null || $sisaKuota > 0;
        $isPoOpen = $product->po_status === 'open';

        $maxOrderQty = $product->maks_qty_per_order ?? 10;
        if ($sisaKuota !== null) {
            $maxOrderQty = min($maxOrderQty, $sisaKuota);
        }

        return response()->json([
            'id'                   => $variant->id,
            'warna'                => $variant->warna,
            'ukuran'               => $variant->ukuran,
            'harga_normal'         => (float) $variant->harga_normal,
            'harga_diskon'         => $variant->harga_diskon !== null ? (float) $variant->harga_diskon : null,
            'harga_aktif'          => (float) $variant->harga_aktif,
            'harga_normal_format'  => 'Rp ' . number_format((float) $variant->harga_normal, 0, ',', '.'),
            'harga_aktif_format'   => 'Rp ' . number_format((float) $variant->harga_aktif, 0, ',', '.'),
            'has_discount'         => $variant->harga_diskon !== null && $variant->harga_diskon < $variant->harga_normal,
            'is_available'         => $isAvailable,
            'status_label'         => $isAvailable ? 'Tersedia' : 'Kuota Penuh',
            'can_order'            => $isPoOpen && $isAvailable,
            'max_qty'              => $isAvailable ? max(1, $maxOrderQty) : 0,
        ]);
    }
}