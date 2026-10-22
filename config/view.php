<?php

return [

    'paths' => [
        resource_path('views'),
    ],

    'compiled' => env(
        'VIEW_COMPILED_PATH',
        realpath(storage_path('framework/views'))
    ),

    // Production: JANGAN compile ulang view di tengah request. Deploy selalu menjalankan view:cache (view:clear lalu
    // compile semua), jadi hasil compile pasti segar. Di Windows, compile ulang saat proses lain sedang membaca file
    // yang sama gagal "rename(...): Access is denied" dan request itu jadi 500 (terukur 22 Okt 2026: 3 kali sehari,
    // termasuk halaman produk). Local dan test tetap mengecek timestamp supaya edit Blade langsung terlihat.
    'check_cache_timestamps' => (bool) env('VIEW_CHECK_CACHE_TIMESTAMPS', env('APP_ENV', 'production') !== 'production'),

];
