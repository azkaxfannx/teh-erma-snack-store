<?php

use App\Http\Controllers\AplikasiController;
use App\Http\Controllers\MidtransNotificationController;
use App\Http\Controllers\Shop\CartController;
use App\Http\Controllers\Shop\HomeController;
use App\Http\Controllers\Shop\LainnyaController;
use App\Http\Controllers\Shop\OrderStatusController;
use App\Http\Controllers\Shop\PageController;
use App\Http\Controllers\Shop\PesananSayaController;
use App\Http\Controllers\Shop\ProductController;
use App\Http\Controllers\Shop\ResellerController;
use App\Http\Controllers\Shop\SeoController;
use App\Http\Controllers\Shop\ShippingController;
use App\Http\Controllers\SoundboxController;
use App\Http\Controllers\KasirAuthController;
use App\Livewire\Kasir\KasirPage;
use App\Livewire\Shop\CheckoutPage;
use App\Models\Page;
use App\Support\Aplikasi;
use Illuminate\Support\Facades\Route;

// Toko online
Route::get('/', HomeController::class)->name('home');
Route::get('/produk', [ProductController::class, 'index'])->name('products.index');
Route::get('/produk/{product:slug}', [ProductController::class, 'show'])->name('products.show');
Route::get('/kategori/{category:slug}', [ProductController::class, 'category'])->name('categories.show');

Route::get('/keranjang', [CartController::class, 'show'])->name('cart.show');
Route::post('/keranjang', [CartController::class, 'add'])->name('cart.add');
Route::put('/keranjang', [CartController::class, 'sync'])->middleware('throttle:240,1')->name('cart.sync');
Route::livewire('/checkout', CheckoutPage::class)->name('checkout');

Route::get('/ongkir/tujuan', [ShippingController::class, 'destinations'])
    ->middleware('throttle:40,1')->name('shipping.destinations');

Route::get('/pesanan/{code}/{token}', [OrderStatusController::class, 'show'])->name('order.show');
Route::post('/pesanan/{code}/{token}/bayar', [OrderStatusController::class, 'pay'])
    ->middleware('throttle:20,1')->name('order.pay');
Route::get('/pesanan/{code}/{token}/status', [OrderStatusController::class, 'status'])
    ->middleware('throttle:60,1')->name('order.status');
Route::post('/pesanan/{code}/{token}/ulasan', [OrderStatusController::class, 'review'])
    ->middleware('throttle:10,1')->name('order.review');
Route::get('/cek-pesanan', [OrderStatusController::class, 'lookupForm'])->name('order.lookup');
Route::post('/cek-pesanan', [OrderStatusController::class, 'lookup'])
    ->middleware('throttle:10,1')->name('order.lookup.submit');

// Pesanan yang dibuat atau dibuka di perangkat ini (tanpa akun) dan halaman info: tab Pesanan dan Lainnya app belanja
Route::get('/pesanan-saya', [PesananSayaController::class, 'index'])->name('orders.mine');
Route::post('/pesanan-saya/hapus', [PesananSayaController::class, 'lupakan'])
    ->middleware('throttle:30,1')->name('orders.mine.forget');
Route::get('/lainnya', LainnyaController::class)->name('more');

// Cangkang app Android (repo app/): kerangka tab per app, verifikasi App Links, link download APK terbaru. File OTA
// (public/unduh/<jenis>/versi.json dan APK bernama versi) disajikan langsung oleh web server, bukan route ini.
Route::get('/app/{jenis}/konfigurasi.json', [AplikasiController::class, 'konfigurasi'])
    ->whereIn('jenis', Aplikasi::JENIS)->name('app.config');
Route::get('/.well-known/assetlinks.json', [AplikasiController::class, 'assetLinks'])->name('app.assetlinks');
Route::get('/unduh/{jenis}/terbaru', [AplikasiController::class, 'unduh'])
    ->whereIn('jenis', Aplikasi::JENIS)->name('app.download');

Route::get('/reseller', [ResellerController::class, 'show'])->name('reseller');
Route::post('/reseller', [ResellerController::class, 'store'])
    ->middleware('throttle:5,10')->name('reseller.store');

Route::get('/faq', [PageController::class, 'faq'])->name('faq');
Route::get('/kontak', [PageController::class, 'contact'])->name('contact');
Route::get('/halaman/{page:slug}', [PageController::class, 'show'])->name('page');
Route::get('/{page:slug}', [PageController::class, 'show'])
    ->whereIn('page', Page::FIXED_SLUGS)->name('page.fixed');

Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [SeoController::class, 'llms'])->name('llms');
Route::get('/feed/google-merchant.xml', [SeoController::class, 'merchantFeed'])->name('feed.merchant');
// file kunci IndexNow (Bing, Yandex, Naver, Seznam): /<32 heksadesimal>.txt
Route::get('/{indexNowKey}.txt', [SeoController::class, 'indexNowKey'])->where('indexNowKey', '[a-f0-9]{32}')->name('indexnow.key');

// Pembayaran
Route::post('/payment/midtrans/notification', MidtransNotificationController::class)->name('midtrans.notification');

// Kasir (tablet) dan soundbox (HP). Layar kasir web mati selama Pengaturan Toko "Kasir lewat web" mati (owner 22 Okt
// 2026: kasir lewat app saja, code tetap disimpan); soundbox web tetap jalan.
Route::middleware('kasir.web')->group(function (): void {
    Route::get('/kasir/masuk', [KasirAuthController::class, 'form'])->name('kasir.login');
    Route::post('/kasir/masuk', [KasirAuthController::class, 'login'])->middleware('throttle:10,1')->name('kasir.login.submit');
    Route::post('/kasir/keluar', [KasirAuthController::class, 'logout'])->name('kasir.logout');
    Route::livewire('/kasir', KasirPage::class)->middleware('kasir')->name('kasir');
    Route::get('/kasir/struk/{order:code}', [KasirAuthController::class, 'receipt'])->middleware('kasir')->name('kasir.receipt');
});

Route::get('/soundbox', [SoundboxController::class, 'page'])->name('soundbox');
Route::prefix('soundbox/api')->middleware('throttle:120,1')->group(function () {
    Route::get('/events', [SoundboxController::class, 'events'])->name('soundbox.events');
    Route::post('/heartbeat', [SoundboxController::class, 'heartbeat'])->name('soundbox.heartbeat');
    Route::post('/test', [SoundboxController::class, 'test'])->name('soundbox.test');
});
