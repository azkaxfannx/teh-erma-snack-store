<?php

return [
    'merchant_id' => env('MIDTRANS_MERCHANT_ID', ''),
    'client_key' => env('MIDTRANS_CLIENT_KEY', ''),
    'server_key' => env('MIDTRANS_SERVER_KEY', ''),
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),

    // Snap (toko online) dan Core API (QRIS kasir, Status API, cancel)
    'snap_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/v1'
        : 'https://app.sandbox.midtrans.com/snap/v1',
    'snap_js' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://app.midtrans.com/snap/snap.js'
        : 'https://app.sandbox.midtrans.com/snap/snap.js',
    'api_url' => env('MIDTRANS_IS_PRODUCTION', false)
        ? 'https://api.midtrans.com'
        : 'https://api.sandbox.midtrans.com',

    // URL notifikasi dikirim lewat header X-Override-Notification di tiap transaksi, jadi tidak bergantung pada
    // isian dashboard Midtrans. Kosong = pakai route('midtrans.notification').
    'notification_url' => env('MIDTRANS_NOTIFICATION_URL'),

    // masa berlaku QRIS kasir dalam menit; Midtrans tidak menyarankan di bawah 15 menit
    'qris_expiry_minutes' => (int) env('MIDTRANS_QRIS_EXPIRY_MINUTES', 15),
    'qris_acquirer' => env('MIDTRANS_QRIS_ACQUIRER', 'gopay'),
];
