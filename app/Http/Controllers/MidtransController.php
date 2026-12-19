<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\MidtransService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MidtransController extends Controller
{
    public function notification(Request $request, MidtransService $midtrans): JsonResponse
    {
        $orderId = (string) $request->input('order_id', '');
        $statusCode = (string) $request->input('status_code', '');
        $grossAmount = (string) $request->input('gross_amount', '');
        $signature = (string) $request->input('signature_key', '');
        $serverKey = (string) config('midtrans.server_key', '');

        if ($serverKey === '' || $orderId === '' || $signature === '') {
            return response()->json(['message' => 'Invalid notification payload'], 403);
        }

        $expectedSignature = hash(
            'sha512',
            $orderId.$statusCode.$grossAmount.$serverKey
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $order = Order::where('kode_pesanan', $orderId)->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $midtrans->applyTransactionUpdate(
            $order,
            (string) $request->input('transaction_status', ''),
            $request->filled('fraud_status') ? (string) $request->input('fraud_status') : null,
            $request->filled('transaction_id') ? (string) $request->input('transaction_id') : null,
            $request->filled('payment_type') ? (string) $request->input('payment_type') : null,
        );

        return response()->json(['message' => 'Notification processed']);
    }
}