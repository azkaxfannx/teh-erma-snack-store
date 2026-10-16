@props([
    'title' => null,
    'fullTitle' => null,
    'description' => null,
    'image' => null,
    'imageAlt' => null,
    'canonical' => null,
    'noindex' => false,
    'ogType' => 'website',
    'price' => null,
    'jsonld' => [],
    // halaman ber-token (status pesanan): URL yang dikirim ke Google Analytics TANPA token, dan referrer dimatikan
    // supaya token tidak bocor lewat page_location maupun page_referrer halaman berikutnya
    'gaPageLocation' => null,
    'noReferrer' => false,
    // halaman berisi komponen Livewire (checkout): Alpine datang dari script Livewire, jadi alpine.js tidak dimuat
    'livewire' => false,
])
@php
    // Judul, deskripsi, dan data terstruktur dirakit dari fakta database (App\Support\Seo dan StructuredData).
    $fullTitle = $fullTitle ?: ($title ? \App\Support\Seo::pageTitle($title) : \App\Support\Seo::homeTitle());
    $metaDescription = \App\Support\Seo::cutWords(\App\Support\Seo::plain($description ?: \App\Support\Seo::homeDescription()), \App\Support\Seo::DESC_MAX);
    $canonicalUrl = $canonical ?: url()->current();
    $ogImage = $image ?: asset('img/og-default.jpg');
    $gaId = \App\Support\Seo::gaId();
    $verifikasiGoogle = \App\Support\Settings::get('seo.google_verification');
    $verifikasiBing = \App\Support\Settings::get('seo.bing_verification');
    // keadaan awal store keranjang di browser (resources/js/keranjang.js); jumlah di badge dari sumber yang sama
    $keranjang = [...\App\Support\Cart::payload(), 'url' => route('cart.sync')];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($noReferrer)
        <meta name="referrer" content="no-referrer">
    @endif
    @if ($gaId)
        {{-- Google tag (gtag.js), Measurement ID dari Pengaturan Toko > SEO dan analitik; hanya di production --}}
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $gaId }}"></script>
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());

            gtag('config', @js($gaId), @js($gaPageLocation ? ['page_location' => $gaPageLocation] : (object) []));
            // event dari komponen Livewire: $this->dispatch('ga-event', name: ..., data: [...])
            window.addEventListener('ga-event', function (e) { var d = e.detail || {}; if (d.name) { gtag('event', d.name, d.data || {}); } });
        </script>
    @endif
    <title>{{ $fullTitle }}</title>
    <meta name="description" content="{{ $metaDescription }}">
    <meta name="robots" content="{{ $noindex ? 'noindex, follow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
    <link rel="canonical" href="{{ $canonicalUrl }}">
    @if ($verifikasiGoogle)
        <meta name="google-site-verification" content="{{ $verifikasiGoogle }}">
    @endif
    @if ($verifikasiBing)
        <meta name="msvalidate.01" content="{{ $verifikasiBing }}">
    @endif
    <meta property="og:type" content="{{ $ogType }}">
    <meta property="og:site_name" content="{{ $store['name'] }}">
    <meta property="og:title" content="{{ $fullTitle }}">
    <meta property="og:description" content="{{ $metaDescription }}">
    <meta property="og:url" content="{{ $canonicalUrl }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ $imageAlt ?: $fullTitle }}">
    <meta property="og:locale" content="id_ID">
    @if ($price !== null)
        <meta property="product:price:amount" content="{{ (int) $price }}">
        <meta property="product:price:currency" content="IDR">
    @endif
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $fullTitle }}">
    <meta name="twitter:description" content="{{ $metaDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">
    @unless ($noindex)
        <script type="application/ld+json">{!! \App\Support\StructuredData::encode(\App\Support\StructuredData::graph([\App\Support\StructuredData::organization(), \App\Support\StructuredData::website(), ...$jsonld])) !!}</script>
        {{-- data terstruktur dari komponen di badan halaman (remah roti); slot dirender sebelum layout, jadi stack sudah terisi --}}
        @stack('jsonld')
    @endunless
    <meta name="theme-color" content="#602A78">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" href="{{ asset('favicon.png') }}" type="image/png">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <script>window.__keranjang = {{ \Illuminate\Support\Js::from($keranjang) }};</script>
    @if ($livewire)
        @include('partials.ketikan-awal')
    @endif
    {{-- script dan style Livewire TIDAK ditulis di sini: Livewire menyisipkannya sendiri hanya di halaman yang punya
         komponennya (checkout). Halaman lain memuat alpine.js sesudah app.js (heuristic STANDAR BF, performa). --}}
    @vite($livewire ? ['resources/css/app.css', 'resources/js/app.js'] : ['resources/css/app.css', 'resources/js/app.js', 'resources/js/alpine.js'])
    {{ $head ?? '' }}
</head>
<body class="min-h-dvh flex flex-col overflow-x-hidden" x-data>
    <a href="#konten" class="sr-only focus:not-sr-only focus:absolute focus:top-3 focus:left-3 focus:z-[60] focus:bg-white focus:px-4 focus:py-2 focus:rounded-full">Langsung ke konten</a>

    <header>
        {{-- Bilah pengumuman: gradasi merek, tautan ke katalog --}}
        <div class="relative z-20">
            <div class="bg-linear-to-r from-gradient-start to-gradient-end">
                <div class="container text-center py-3" role="region" aria-label="Pengumuman">
                    <p class="text-sm font-medium leading-tight">
                        <span>{{ $announcement }}</span>
                        <a href="{{ route('products.index') }}" class="font-bold interactive:underline whitespace-nowrap">Belanja sekarang &rarr;</a>
                    </p>
                </div>
            </div>
        </div>

        {{-- Header: logo bulat di tengah menjorok ke hero, menu kiri, keranjang kanan, tepi bawah bergelombang --}}
        <div class="relative z-10 site-header" id="site-header"
             x-data="{ menu: false, meganav: false }"
             x-on:keydown.escape.window="menu = false; meganav = false">
            <div class="lg:relative">
                <div class="absolute inset-0 -z-[2]" style="background-image: linear-gradient(to bottom, #fbf6ee, #f0e6d8);"></div>
                <div class="px-4 lg:px-8 relative z-50 lg:static flex items-center justify-between py-4 lg:py-0 min-h-[4.375rem] xl:gap-4">
                    {{-- logo --}}
                    <div class="flex justify-center order-2 flex-1 grow shrink-0 lg:grow-0 lg:shrink xl:grow xl:shrink-0">
                        {{-- data-awal-halaman: tujuan focus sesudah tombol kembali ke atas (footer) ditekan --}}
                        <a href="{{ route('home') }}" data-awal-halaman class="absolute left-1/2 -translate-x-1/2 top-[0.31rem] lg:top-2 block size-[4.44rem] lg:size-[7.9185rem] rounded-full transition-transform duration-150 interactive:-rotate-6" aria-label="{{ $store['name'] }}, ke beranda">
                            {{-- WebP 256 cukup untuk 71 px DPR 3 dan 127 px DPR 2 (PNG 512 lama 249 KB) --}}
                            <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" srcset="{{ \App\Support\Aset::url('img/logo-256.webp') }} 256w, {{ \App\Support\Aset::url('img/logo-512.webp') }} 512w" sizes="(min-width: 64rem) 127px, 71px"
                                 alt="Logo {{ $store['name'] }}" width="256" height="256" class="size-full rounded-full drop-shadow-[-3px_4px_0_rgba(96,42,120,0.35)]">
                        </a>
                    </div>

                    {{-- menu kiri --}}
                    <div class="flex order-1 flex-1">
                        <button type="button" class="relative lg:hidden -ml-2 size-12 p-3 flex flex-col justify-center" aria-label="Buka menu" x-on:click="menu = true" x-bind:aria-expanded="menu">
                            <x-ikon name="menu" class="size-6" />
                        </button>
                        <nav class="hidden lg:flex lg:items-center lg:-ml-3" aria-label="Menu utama">
                            <ul class="flex list-none p-0 m-0 lg:[&>li]:px-3">
                                <li class="flex min-h-27 items-center leading-none">
                                    <button type="button" class="flex items-center gap-2 rounded-full px-3 py-1.5 lg:text-sm xl:text-lg font-medium transition-colors aria-expanded:bg-cream-500"
                                            x-on:click="meganav = !meganav" x-bind:aria-expanded="meganav" aria-controls="meganav-produk">
                                        <span>Produk</span>
                                        <x-ikon name="chevron-down" class="size-3.5 transition-transform duration-200" x-bind:class="meganav && 'rotate-180'" />
                                    </button>
                                </li>
                                <li class="flex min-h-27 items-center leading-none">
                                    <a href="{{ route('page.fixed', 'tentang-kami') }}" class="flex items-center rounded-full px-3 py-1.5 lg:text-sm xl:text-lg font-medium leading-7">Tentang kami</a>
                                </li>
                                <li class="flex min-h-27 items-center leading-none">
                                    <a href="{{ route('reseller') }}" class="flex items-center rounded-full px-3 py-1.5 lg:text-sm xl:text-lg font-medium leading-7">Reseller</a>
                                </li>
                            </ul>
                        </nav>
                    </div>

                    {{-- kanan: keranjang --}}
                    <div class="flex items-center justify-end order-3 flex-1 gap-3">
                        <a href="{{ route('order.lookup') }}" class="hidden xl:inline-flex rounded-full px-3 py-1.5 text-lg font-medium">Cek pesanan</a>
                        {{-- tinggi 43-44 px seperti tombol header rujukan ("Find in Store" h43): py 10px + isi 20px + garis --}}
                        <button type="button" class="button button-primary-solid hidden lg:inline-flex !tracking-normal !normal-case !py-2.5 !gap-3 !text-base !font-medium !leading-[.95]"
                                x-on:click="$store.keranjang.buka()">
                            <x-ikon name="bag" class="size-4" />
                            <span>Keranjang</span>
                            <span class="min-w-5 h-5 px-1.5 rounded-full bg-primary text-white text-xs font-bold inline-flex items-center justify-center tabular-nums" x-text="$store.keranjang.jumlah">{{ $keranjang['jumlah'] }}</span>
                        </button>
                        {{-- nama aksesibel memuat angka badge yang terlihat (axe label-content-name-mismatch) --}}
                        <button type="button" class="lg:hidden relative -mr-2 size-12 p-3 flex items-center justify-center" aria-label="Buka keranjang, {{ $keranjang['jumlah'] }} bungkus"
                                :aria-label="'Buka keranjang, ' + $store.keranjang.jumlah + ' bungkus'" x-on:click="$store.keranjang.buka()">
                            <x-ikon name="bag" class="size-6" />
                            <span class="absolute top-1 right-0.5 min-w-5 h-5 px-1 rounded-full bg-primary text-white text-[0.6875rem] font-bold inline-flex items-center justify-center tabular-nums" x-text="$store.keranjang.jumlah" x-show="$store.keranjang.jumlah > 0" @if ($keranjang['jumlah'] === 0) style="display: none" @endif>{{ $keranjang['jumlah'] }}</span>
                        </button>
                    </div>
                </div>

                {{-- meganav produk (desktop) --}}
                <div id="meganav-produk" class="hidden lg:block absolute inset-x-0 top-0 pt-27 -z-[1] bg-linear-to-b from-cream-200 to-cream-500 shadow-lg"
                     x-show="meganav" x-cloak x-transition.opacity.duration.150ms x-on:click.outside="meganav = false">
                    <div class="container grid grid-cols-12 py-12 divide-x divide-cream-900">
                        <div class="col-span-3 pr-8 space-y-4">
                            <div class="heading-md">Produk kami</div>
                            <p class="body-md pb-4">Keripik, kerupuk, dan aneka snack dari Cilacap. Pilih yang kamu suka, kami kirim ke seluruh Indonesia.</p>
                            <a href="{{ route('products.index') }}" class="button button-primary w-full">
                                <x-ikon name="sparkle" class="size-3" /><span>Lihat semua</span><x-ikon name="sparkle" class="size-3" />
                            </a>
                        </div>
                        <div class="col-span-3 px-8 xl:px-12">
                            <div class="text-xs uppercase font-bold mb-4 xl:mb-6 text-primary/80 tracking-wider">Kategori</div>
                            <ul class="space-y-2">
                                @foreach ($navCategories as $cat)
                                    <li><a href="{{ route('categories.show', $cat['slug']) }}" class="py-0.5 text-lg font-bold interactive:underline">{{ $cat['name'] }}</a></li>
                                @endforeach
                                <li><a href="{{ route('products.index') }}" class="py-0.5 text-lg font-bold interactive:underline">Semua camilan</a></li>
                            </ul>
                        </div>
                        <div class="col-span-6 px-8">
                            <div class="text-xs uppercase font-bold mb-4 xl:mb-6 text-primary/80 tracking-wider">Favorit</div>
                            <div class="grid grid-cols-3 gap-4">
                                @foreach ($navFavorites as $fav)
                                    <a href="{{ route('products.show', $fav['slug']) }}" class="group block">
                                        <div class="aspect-square rounded-2xl bg-cream-500 overflow-hidden">
                                            @if ($fav['image'])
                                                <img src="{{ $fav['image'] }}" alt="" class="size-full object-cover transition-transform duration-200 group-interactive:scale-105" loading="lazy">
                                            @endif
                                        </div>
                                        <div class="pt-3 font-bold leading-tight">{{ $fav['name'] }}</div>
                                        <div class="text-sm">{{ \App\Support\Money::rupiah($fav['price']) }}</div>
                                    </a>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- menu HP layar penuh --}}
            <nav class="fixed z-40 inset-0 pt-28 bg-cream-200 overflow-y-auto lg:hidden" aria-label="Menu HP"
                 x-show="menu" x-cloak x-transition.opacity.duration.150ms>
                <button type="button" class="absolute top-4 left-2 size-12 p-3" aria-label="Tutup menu" x-on:click="menu = false"><x-ikon name="close" class="size-6" /></button>
                <div class="px-gutter pb-16 divide-y-2 divide-cream-500 space-y-6 *:pb-6">
                    <ul class="space-y-4">
                        <li><a href="{{ route('products.index') }}" class="block py-2 text-xl font-medium leading-7">Semua camilan</a></li>
                        @foreach ($navCategories as $cat)
                            <li><a href="{{ route('categories.show', $cat['slug']) }}" class="block py-2 text-xl font-medium leading-7">{{ $cat['name'] }}</a></li>
                        @endforeach
                        <li><a href="{{ route('page.fixed', 'tentang-kami') }}" class="block py-2 text-xl font-medium leading-7">Tentang kami</a></li>
                        <li><a href="{{ route('reseller') }}" class="block py-2 text-xl font-medium leading-7">Jadi reseller</a></li>
                    </ul>
                    <ul>
                        <li><a href="{{ route('order.lookup') }}" class="block py-2 text-sm leading-loose">Cek pesanan</a></li>
                        <li><a href="{{ route('page.fixed', 'cara-pesan') }}" class="block py-2 text-sm leading-loose">Cara pesan</a></li>
                        <li><a href="{{ route('faq') }}" class="block py-2 text-sm leading-loose">FAQ</a></li>
                        <li><a href="{{ route('contact') }}" class="block py-2 text-sm leading-loose">Kontak</a></li>
                    </ul>
                    <div class="flex flex-col items-start gap-4">
                        <button type="button" class="button button-primary-solid !tracking-tight !normal-case !font-medium !text-base" x-on:click="menu = false; $store.keranjang.buka()">
                            <x-ikon name="bag" class="size-5" /><span>Lihat keranjang</span>
                        </button>
                    </div>
                </div>
            </nav>
        </div>
    </header>

    <main id="konten" class="flex-1 relative z-0">
        {{ $slot }}
    </main>

    @include('shop.partials.footer')

    @include('shop.partials.keranjang-laci')

    {{-- Tombol WhatsApp melayang (rujukan Kartika Sari dan Amanda Brownies), di dalam landmark supaya pembaca layar
         tidak menemukannya di luar region (axe region). Tombol kembali ke atas (ujung footer) menumpuk tepat di atasnya:
         ubah posisi atau ukuran di sini = ubah juga di sana. data-melayang dipakai alat/uji/audit-section.mjs --}}
    <aside aria-label="Chat WhatsApp">
        <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" data-melayang
           class="fixed z-30 right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] lg:right-6 lg:bottom-6 size-14 rounded-full bg-wa text-white flex items-center justify-center shadow-[-2px_4px_0_0_#602A78] transition-transform duration-150 interactive:-translate-y-0.5"
           aria-label="Chat WhatsApp {{ $store['name'] }}">
            <x-ikon name="whatsapp" class="size-8" />
        </a>
    </aside>

    {{ $scripts ?? '' }}
</body>
</html>
