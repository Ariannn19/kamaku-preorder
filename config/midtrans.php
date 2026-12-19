<?php

return [
    'merchant_id' => env('MIDTRANS_MERCHANT_ID'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'is_production' => env('MIDTRANS_IS_PRODUCTION', false),
    'is_sanitized' => env('MIDTRANS_IS_SANITIZED', true),
    'is_3ds' => env('MIDTRANS_IS_3DS', true),
    'admin_fee_flat' => (int) env('MIDTRANS_ADMIN_FEE_FLAT', 4000),
    'admin_fee_percent' => (float) env('MIDTRANS_ADMIN_FEE_PERCENT', 0),
];