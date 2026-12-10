<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MidtransController extends Controller
{
    public function notification(Request $request): JsonResponse
    {
        $payload = $request->all();

        $orderId     = $payload['order_id'] ?? '';
        $statusCode  = $payload['status_code'] ?? '';
        $grossAmount = $payload['gross_amount'] ?? '';
        $signature   = $payload['signature_key'] ?? '';

        $expectedSignature = hash(
            'sha512',
            $orderId . $statusCode . $grossAmount . config('midtrans.server_key')
        );

        if (! hash_equals($expectedSignature, $signature)) {
            return response()->json(['message' => 'Invalid signature'], 403);
        }

        $order = Order::where('kode_pesanan', $orderId)->first();

        if (! $order) {
            return response()->json(['message' => 'Order not found'], 404);
        }

        $transactionStatus = $payload['transaction_status'] ?? '';
        $fraudStatus       = $payload['fraud_status'] ?? '';

        DB::transaction(function () use ($order, $transactionStatus, $fraudStatus) {
            if ($transactionStatus === 'capture') {
                if ($fraudStatus === 'accept') {
                    $this->markAsPaid($order);
                }
            } elseif ($transactionStatus === 'settlement') {
                $this->markAsPaid($order);
            } elseif ($transactionStatus === 'pending') {
                $order->update([
                    'payment_status' => 'pending',
                ]);
            } elseif ($transactionStatus === 'expire') {
                $order->update([
                    'payment_status' => 'expire',
                    'order_status'   => 'dibatalkan',
                ]);
            } elseif (in_array($transactionStatus, ['cancel', 'deny'], true)) {
                $order->update([
                    'payment_status' => 'cancel',
                    'order_status'   => 'dibatalkan',
                ]);
            }
        });

        return response()->json(['message' => 'Notification processed']);
    }

    private function markAsPaid(Order $order): void
    {
        if ($order->payment_status === 'settlement') {
            return;
        }

        $order->update([
            'payment_status' => 'settlement',
            'order_status'   => 'diproduksi',
        ]);
    }
}