<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class ShippingApiController extends Controller
{
    public function __construct(
        private readonly RajaOngkirService $rajaOngkir
    ) {}

    /**
     * GET /api/shipping/destinations?q=dago
     */
    public function destinations(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['required', 'string', 'min:3', 'max:100'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:20'],
        ]);

        try {
            $results = $this->rajaOngkir->searchDestination(
                $validated['q'],
                (int) ($validated['limit'] ?? 10)
            );

            return response()->json([
                'data' => $results,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Tidak dapat memuat data wilayah tujuan saat ini.',
                'data' => [],
            ], 502);
        }
    }

    /**
     * POST /api/shipping/cost
     * Body: { address_id | destination_id, weight?, courier? }
     */
    public function cost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['nullable', 'integer', 'min:1', 'required_without:destination_id'],
            'destination_id' => ['nullable', 'integer', 'min:1', 'required_without:address_id'],
            'weight' => ['nullable', 'integer', 'min:1'],
            'courier' => ['nullable', 'string', 'max:50'],
        ]);

        $destinationId = isset($validated['destination_id']) ? (int) $validated['destination_id'] : null;

        if (! empty($validated['address_id'])) {
            $user = $request->user();
            if (! $user) {
                return response()->json(['message' => 'Silakan login terlebih dahulu.'], 401);
            }

            $address = DB::table('user_addresses')
                ->where('id', (int) $validated['address_id'])
                ->where('user_id', $user->id)
                ->first(['id', 'rajaongkir_destination_id']);

            if (! $address) {
                return response()->json(['message' => 'Alamat tidak ditemukan.'], 404);
            }

            if (! $address->rajaongkir_destination_id) {
                return response()->json([
                    'message' => 'Alamat ini belum memiliki ID tujuan RajaOngkir. Silakan perbarui alamat terlebih dahulu.',
                ], 422);
            }

            $destinationId = (int) $address->rajaongkir_destination_id;
        }

        $weight = isset($validated['weight']) ? (int) $validated['weight'] : $this->resolveCartWeight($request);

        if ($weight <= 0) {
            return response()->json([
                'message' => 'Keranjang kosong atau berat produk belum valid.',
            ], 422);
        }

        try {
            $options = $this->rajaOngkir->calculateCost(
                $destinationId,
                $weight,
                $validated['courier'] ?? null
            );

            return response()->json([
                'meta' => [
                    'destination_id' => $destinationId,
                    'weight_gram' => $weight,
                ],
                'data' => $options,
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json([
                'message' => 'Gagal menghitung ongkos kirim saat ini. Silakan coba lagi.',
                'data' => [],
            ], 502);
        }
    }

    private function resolveCartWeight(Request $request): int
    {
        $user = $request->user();
        if (! $user) {
            return 0;
        }

        $dbWeight = (int) DB::table('cart_items')
            ->join('product_variant_details', 'product_variant_details.id', '=', 'cart_items.product_variant_detail_id')
            ->where('cart_items.user_id', $user->id)
            ->selectRaw('COALESCE(SUM(cart_items.qty * product_variant_details.berat_gram), 0) as total_weight')
            ->value('total_weight');

        if ($dbWeight > 0) {
            return $dbWeight;
        }

        // Fallback sementara selama CartController/CheckoutController masih memakai session('cart')
        $sessionCart = session('cart', []);
        if (empty($sessionCart)) {
            return 0;
        }

        $weights = DB::table('product_variant_details')
            ->whereIn('id', array_map('intval', array_keys($sessionCart)))
            ->pluck('berat_gram', 'id');

        $total = 0;
        foreach ($sessionCart as $detailId => $item) {
            $qty = max(1, (int) ($item['qty'] ?? 1));
            $total += (int) ($weights[(int) $detailId] ?? 0) * $qty;
        }

        return $total;
    }
}