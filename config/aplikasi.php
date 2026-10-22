<?php

/*
 * Tiga app Android Teh Erma (repo app/, satu codebase Flutter, flavor belanja, admin, kasir). Isi layarnya halaman web
 * ini; yang native cangkangnya (bar tab, splash, OTA, jembatan JS). File ini SUMBER daftar tab: app membacanya lewat
 * GET /app/{jenis}/konfigurasi.json tiap kali dibuka, jadi tab bisa diganti tanpa APK baru. Salinan cadangannya di
 * app/lib/inti/konfigurasi.dart (KonfigurasiApp::bawaanUntuk), dipakai saat app dibuka tanpa jaringan; ubah keduanya
 * bersamaan.
 *
 * Ikon = nama Material Symbols yang dikenal app/lib/inti/ikon.dart (nama lain tampil sebagai ikon cadangan).
 */

$appLain = [
    'wa.me', 'api.whatsapp.com', 'chat.whatsapp.com',
    'maps.google.com', 'google.com/maps', 'maps.app.goo.gl', 'goo.gl/maps',
    // dompet digital dari halaman pembayaran: dibuka di app-nya, bukan di WebView
    'gojek.link', 'gopay.co.id', 'shopee.co.id/universal-link',
    'play.google.com',
    'instagram.com', 'tiktok.com', 'facebook.com', 'youtube.com', 'youtu.be', 'x.com', 'twitter.com', 't.me',
];

return [

    /* Kontrak JSON yang dimengerti app 1.0.x. Naikkan HANYA kalau bentuknya berubah tidak kompatibel. */
    'kontrak' => 1,

    /* Warna bar tab native, token resources/css/app.css: aktif --color-primary, diam --color-night-sky-300 (4,87:1 di
       atas putih), garis --color-cream-900, pil --color-primary-soft. app_bar = latar app bar native tiap layar (krem
       body toko; panel admin putih seperti topbar Filament). */
    'warna' => [
        'aktif' => '#602A78',
        'diam' => '#7D6B85',
        'alas' => '#FFFFFF',
        'garis' => '#EADDC9',
        'pil' => '#F2E8F6',
        'app_bar' => '#FBF6EE',
    ],

    /*
     * Aksi di kanan app bar native per app (App\Support\Aplikasi::konfigurasi). Bentuk:
     *   jalur   path toko, dibuka sebagai layar baru di tab aktif
     *   buka    alamat di luar app (WhatsApp); 'wa-toko' diganti link WhatsApp toko dari Pengaturan Toko
     *   js      dijalankan di halaman yang tampil (membuka modal notifikasi Filament)
     *   lencana angka kecil di atas ikon, dilapor halaman (keranjang: store Alpine keranjang; notifikasi: badge Filament)
     */
    'aksi' => [
        'belanja' => [
            ['kunci' => 'chat', 'ikon' => 'chat', 'label' => 'Chat WhatsApp', 'buka' => 'wa-toko'],
            ['kunci' => 'keranjang', 'ikon' => 'shopping_bag', 'label' => 'Keranjang', 'jalur' => '/keranjang', 'lencana' => 'keranjang'],
        ],
        'admin' => [
            ['kunci' => 'notifikasi', 'ikon' => 'notifications', 'label' => 'Notifikasi', 'lencana' => 'notifikasi',
                'js' => "window.dispatchEvent(new CustomEvent('open-modal',{detail:{id:'database-notifications'}}))"],
        ],
        'kasir' => [],
    ],

    'jenis' => [
        'belanja' => [
            'nama' => 'Teh Erma Snack',
            'paket' => 'id.tehermasnack.belanja',
            'tab' => [
                ['kunci' => 'beranda', 'label' => 'Beranda', 'ikon' => 'home', 'jalur' => '/'],
                ['kunci' => 'produk', 'label' => 'Produk', 'ikon' => 'storefront', 'jalur' => '/produk', 'awalan' => ['/produk', '/kategori']],
                ['kunci' => 'pesanan', 'label' => 'Pesanan', 'ikon' => 'receipt_long', 'jalur' => '/pesanan-saya', 'awalan' => ['/pesanan', '/cek-pesanan'], 'muat_ulang_saat_dibuka' => true],
                ['kunci' => 'lainnya', 'label' => 'Lainnya', 'ikon' => 'more_horiz', 'jalur' => '/lainnya', 'awalan' => ['/reseller', '/faq', '/kontak', '/halaman']],
            ],
            // halaman pesanan sesudah checkout: layar keranjang dan checkout di bawahnya dibuang dari tumpukan, jadi back
            // pulang ke akar tab, bukan ke form checkout yang sudah terkirim
            'tumpukan_bersih' => ['^/pesanan/[^/]+/[^/]+$'],
            'buka_di_browser' => ['accounts.google.com'],
            'buka_di_app_lain' => $appLain,
        ],
        'admin' => [
            'nama' => 'Admin Teh Erma',
            'paket' => 'id.tehermasnack.admin',
            'tab' => [
                ['kunci' => 'dasbor', 'label' => 'Dasbor', 'ikon' => 'dashboard', 'jalur' => '/admin', 'muat_ulang_saat_dibuka' => true],
                ['kunci' => 'pesanan', 'label' => 'Pesanan', 'ikon' => 'receipt_long', 'jalur' => '/admin/orders', 'muat_ulang_saat_dibuka' => true],
                ['kunci' => 'produk', 'label' => 'Produk', 'ikon' => 'inventory_2', 'jalur' => '/admin/products'],
                ['kunci' => 'stok', 'label' => 'Stok', 'ikon' => 'warehouse', 'jalur' => '/admin/stock-levels', 'muat_ulang_saat_dibuka' => true],
                // semua menu panel (termasuk Pengaturan toko): sidebar Filament disembunyikan di app (App\Filament\Pages\MenuApp)
                ['kunci' => 'menu', 'label' => 'Menu', 'ikon' => 'menu', 'jalur' => '/admin/menu'],
            ],
            'buka_di_browser' => ['accounts.google.com'],
            'buka_di_app_lain' => $appLain,
        ],
        'kasir' => [
            'nama' => 'Kasir Teh Erma',
            'paket' => 'id.tehermasnack.kasir',
            'tab' => [
                ['kunci' => 'kasir', 'label' => 'Kasir', 'ikon' => 'point_of_sale', 'jalur' => '/kasir'],
                ['kunci' => 'soundbox', 'label' => 'Soundbox', 'ikon' => 'volume_up', 'jalur' => '/soundbox'],
            ],
            'buka_di_browser' => ['accounts.google.com'],
            'buka_di_app_lain' => $appLain,
        ],
    ],

    /*
     * Sidik SHA-256 sertifikat penandatangan APK release (keystore app/android/kunci/teh-erma-rilis.jks, di luar git,
     * dibuat app/alat/buat-kunci-rilis.py 22 Okt 2026), untuk /.well-known/assetlinks.json (Android App Links). Sidik
     * sertifikat itu PUBLIK (tercetak di tiap APK), bukan rahasia. Kalau belanja kelak masuk Google Play dengan Play App
     * Signing, sidik kunci Play WAJIB ditambahkan di sini, kalau tidak link toko terbuka di browser, bukan di app.
     */
    'sidik_sertifikat' => [
        '4E:05:35:94:C8:7E:71:49:D9:EA:2A:32:EC:79:0F:61:2D:92:89:FB:0B:96:9F:1E:80:8D:64:09:89:EA:22:28',
    ],

];
