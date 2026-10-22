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
    // baris "Bagikan halaman ini" di footer; halaman produk mematikannya karena punya baris bagikan sendiri di kolom produk
    'bagikanDiFooter' => true,
    // judul layar di app bar native app belanja (meta teherma:judul); bawaan = $title, lalu nama toko
    'judulApp' => null,
])
@php
    // Judul, deskripsi, dan data terstruktur dirakit dari fakta database (App\Support\Seo dan StructuredData).
    $fullTitle = $fullTitle ?: ($title ? \App\Support\Seo::pageTitle($title) : \App\Support\Seo::homeTitle());
    // batas huruf DAN lebar piksel cuplikan (Seo::DESC_MAX_PX): deskripsi yang lebih lebar dipotong di batas kata
    $metaDescription = \App\Support\Seo::cutWords(\App\Support\Seo::plain($description ?: \App\Support\Seo::homeDescription()), \App\Support\Seo::DESC_MAX, \App\Support\Seo::DESC_MAX_PX);
    $canonicalUrl = $canonical ?: url()->current();
    $ogImage = $image ?: asset('img/og-default.jpg');
    $gaId = \App\Support\Seo::gaId();
    $verifikasiGoogle = \App\Support\Settings::get('seo.google_verification');
    $verifikasiBing = \App\Support\Settings::get('seo.bing_verification');
    // keadaan awal store keranjang di browser (resources/js/keranjang.js); jumlah di badge dari sumber yang sama
    $keranjang = [...\App\Support\Cart::payload(), 'url' => route('cart.sync')];
    // MODE APP (22 Okt 2026, owner: "pastikan behavior semua app-nya full native"): halaman dibuka dari app Android Teh
    // Erma. App punya app bar, bar tab, dan tombol kembali native, jadi pita pengumuman, header, footer, breadcrumb, dan
    // tombol WhatsApp melayang website TIDAK dirender; judul layar dikirim lewat meta teherma:judul. Mesin pencari tidak
    // pernah melihat mode ini (dipilih dari User-Agent app, App\Support\Aplikasi).
    $dalamApp = \App\Support\Aplikasi::jenis(request());
@endphp
<!DOCTYPE html>
<html lang="id"@if ($dalamApp) data-app="{{ $dalamApp }}"@endif>
<head>
    <meta charset="utf-8">
    @if ($dalamApp)
        <meta name="teherma:judul" content="{{ $judulApp ?? $title ?? $store['name'] }}">
    @endif
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if ($noReferrer)
        <meta name="referrer" content="no-referrer">
    @endif
    @if ($gaId)
        {{-- Google tag (gtag.js), Measurement ID dari Pengaturan Toko > SEO dan analitik; hanya di production. gtag() dan
             dataLayer didefinisikan di awal, jadi page_view, view_item, dan purchase tetap antre; file gtag.js (sekitar
             178 KB) baru disuntik sesudah event load supaya tidak berebut bandwidth dengan gambar LCP (Lighthouse
             22 Okt 2026). Dulu <script async> di head --}}
        <script>
            window.dataLayer = window.dataLayer || [];
            function gtag(){dataLayer.push(arguments);}
            gtag('js', new Date());

            gtag('config', @js($gaId), @js($gaPageLocation ? ['page_location' => $gaPageLocation] : (object) []));
            // event dari komponen Livewire: $this->dispatch('ga-event', name: ..., data: [...])
            window.addEventListener('ga-event', function (e) { var d = e.detail || {}; if (d.name) { gtag('event', d.name, d.data || {}); } });
            window.addEventListener('load', function () {
                var s = document.createElement('script');
                s.async = true;
                s.src = 'https://www.googletagmanager.com/gtag/js?id={{ $gaId }}';
                document.head.appendChild(s);
            });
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

    @unless ($dalamApp)
    <header>
        {{-- Bilah pengumuman: gradasi merek, tautan ke katalog --}}
        <div class="relative z-20">
            <div class="bg-linear-to-r from-gradient-start to-gradient-end">
                <div class="container text-center py-3" role="region" aria-label="Pengumuman">
                    <p class="text-sm font-medium leading-tight">
                        <span>{{ $announcement }}</span>
                        {{-- sr-only pembeda dari tombol hero "Belanja sekarang" (anchor text kembar, Seobility 22 Okt 2026) --}}
                        <a href="{{ route('products.index') }}" class="font-bold interactive:underline whitespace-nowrap">Belanja sekarang<span class="sr-only">, lihat semua camilan</span> &rarr;</a>
                    </p>
                </div>
            </div>
        </div>

        {{-- Header: logo bulat di tengah menjorok ke hero, menu kiri, keranjang kanan, tepi bawah bergelombang --}}
        {{-- menu-hp: kabar buka/tutup menu HP untuk tombol melayang (disembunyikan selama menu terbuka, karena x-trap.inert
             menandai semua di luar panel aria-hidden padahal tombolnya tetap bisa diklik) --}}
        <div class="relative z-10 site-header" id="site-header"
             x-data="{ menu: false, meganav: false, menuDibuka: false, meganavDibuka: false }"
             x-effect="$dispatch('menu-hp', menu); if (menu) menuDibuka = true; if (meganav) meganavDibuka = true"
             x-on:keydown.escape.window="menu = false; meganav = false">
            <div class="lg:relative">
                {{-- latar header membawa gelombang tepi bawahnya sebagai ::after (app.css .site-header-bg): seperti rujukan,
                     gelombang ada di layer latar (z -2), jadi logo yang menggantung dicat DI ATAS gelombang dan panel
                     meganav yang terbuka menutupinya (bedah-lapisan 16 Okt 2026; sebelumnya gelombang dicat di atas logo) --}}
                <div class="site-header-bg absolute inset-0 -z-[2]" style="background-image: linear-gradient(to bottom, #fbf6ee, #f0e6d8);"></div>
                <div class="px-4 lg:px-8 relative z-50 lg:static flex items-center justify-between py-4 lg:py-0 min-h-[4.375rem] xl:gap-4">
                    {{-- logo --}}
                    <div class="flex justify-center order-2 flex-1 grow shrink-0 lg:grow-0 lg:shrink xl:grow xl:shrink-0">
                        {{-- data-awal-halaman: tujuan focus sesudah tombol kembali ke atas (footer) ditekan --}}
                        <a href="{{ route('home') }}" data-awal-halaman class="absolute left-1/2 -translate-x-1/2 top-[0.31rem] lg:top-2 block size-[4.44rem] lg:size-[7.9185rem] rounded-full transition-transform duration-150 interactive:-rotate-6" aria-label="{{ $store['name'] }}, ke beranda">
                            {{-- WebP 256 cukup untuk 71 px DPR 3 dan 127 px DPR 2 (PNG 512 lama 249 KB) --}}
                            <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" srcset="{{ \App\Support\Aset::url('img/logo-256.webp') }} 256w, {{ \App\Support\Aset::url('img/logo-512.webp') }} 512w" sizes="(min-width: 64rem) 127px, 71px"
                                 alt="Logo {{ $store['name'] }}" width="256" height="256" class="size-full rounded-full">
                        </a>
                    </div>

                    {{-- menu kiri --}}
                    <div class="flex order-1 flex-1">
                        {{-- toggle seperti rujukan: ikon garis berganti X saat terbuka, header tetap di atas panel menu --}}
                        <button type="button" class="relative lg:hidden -ml-2 size-12 p-3 flex flex-col justify-center" aria-label="Buka menu" x-bind:aria-label="menu ? 'Tutup menu' : 'Buka menu'"
                                x-on:click="menu = !menu" x-bind:aria-expanded="menu" aria-controls="menu-hp">
                            <span class="absolute top-1/2 left-1/2 size-6 -mt-3 -ml-3" x-show="!menu" x-transition.scale.80><x-ikon name="menu" class="size-6" /></span>
                            <span class="absolute top-1/2 left-1/2 size-6 -mt-3 -ml-3" x-show="menu" x-transition.scale.80 style="display: none"><x-ikon name="close" class="size-6" /></span>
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
                        {{-- sr-only pembeda dari link "Cek pesanan" di footer dan di isi FAQ (anchor text kembar) --}}
                        <a href="{{ route('order.lookup') }}" class="hidden xl:inline-flex rounded-full px-3 py-1.5 text-lg font-medium">Cek pesanan<span class="sr-only">: status dan resi</span></a>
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

                {{-- meganav produk (desktop). Kelas kolom, link kategori, dan kartu favorit disalin dari meganav rujukan
                     yang DIBUKA dan diukur (alat/rujukan/bedah-megamenu.mjs, 1024/1440/1920, 16 Okt 2026): container selebar
                     layar padding 32 px, kartu putih bertepi krem dengan pill kategori, gelombang di tepi bawah panel
                     (.meganav-panel::after). Tambahan toko: harga di kartu (PP 80/2019 Pasal 13, sama dengan kartu katalog) --}}
                <div id="meganav-produk" class="meganav-panel hidden lg:block absolute inset-x-0 top-0 pt-27 -z-[1] bg-linear-to-b from-cream-200 to-cream-500 shadow-lg"
                     x-show="meganav" x-cloak x-transition.opacity.duration.150ms x-on:click.outside="meganav = false">
                    {{-- isi panel baru dirender saat pertama dibuka (lalu tetap ada, supaya fade tutupnya tidak kosong), dan link-nya
                         :href (tanpa atribut href di HTML awal): kategori dan favorit di sini kembar dengan pill, kartu, dan footer,
                         jadi perayap menghitungnya sebagai anchor text kembar (Seobility 22 Okt 2026). Tampilan tidak berubah --}}
                    <template x-if="meganavDibuka">
                    <div class="grid grid-cols-12 px-8 py-12 divide-x divide-cream-900">
                        <div class="col-span-3 pr-12 space-y-4">
                            <div class="heading-md">Produk kami</div>
                            <p class="body-md pb-4">Keripik, kerupuk, dan aneka snack dari Cilacap. Pilih yang kamu suka, kami kirim ke seluruh Indonesia.</p>
                            <a :href="@js(route('products.index'))" class="button button-primary w-full meganav-content-button">
                                <x-ikon name="sparkle" class="size-3" /><span>Lihat semua</span><x-ikon name="sparkle" class="size-3" />
                            </a>
                        </div>
                        <div class="col-span-3 pl-4 pr-8 xl:pl-8 xl:pr-12">
                            <div class="text-xs uppercase font-bold leading-none tracking-[0.04em] mb-4 xl:mb-6 text-primary/80">Kategori</div>
                            <ul class="space-y-2">
                                @foreach ($navCategories as $cat)
                                    <li><a :href="@js(route('categories.show', $cat['slug']))" class="inline-block py-2 heading-xs transition interactive:underline">{{ $cat['name'] }}</a></li>
                                @endforeach
                                <li><a :href="@js(route('products.index'))" class="inline-block py-2 heading-xs transition interactive:underline">Semua camilan</a></li>
                            </ul>
                        </div>
                        <div class="col-span-6 pl-8">
                            <div class="text-xs uppercase font-bold leading-none tracking-[0.04em] mb-4 xl:mb-6 text-primary/80">Favorit</div>
                            <div class="grid grid-cols-3 gap-4">
                                @foreach ($navFavorites as $fav)
                                    <div class="border-2 border-cream-500 bg-white p-4 rounded-lg hover:shadow-lg transition">
                                        <a :href="@js(route('products.show', $fav['slug']))" class="flex flex-col items-center gap-3 text-center">
                                            {{-- alt untuk perayap (Seobility menghitung alt="" sebagai gambar tanpa alt), aria-hidden karena
                                                 nama produk sudah jadi teks link di bawahnya --}}
                                            @if ($fav['image'])
                                                <img src="{{ $fav['image'] }}" alt="{{ $fav['name'] }}" aria-hidden="true" class="block w-full aspect-square object-contain object-center" loading="lazy">
                                            @endif
                                            @if (! empty($fav['category']))
                                                {{-- satu baris (STANDAR C): di 1024 kartu cuma 103 px dan "ANEKA SNACK" patah dua; pill boleh
                                                     melebar ke padding kartu --}}
                                                <span class="tag tag-netral inline-flex items-center justify-center whitespace-nowrap min-h-[1.625rem] px-[0.88rem] rounded-full text-[0.625rem] font-semibold">{{ $fav['category'] }}</span>
                                            @endif
                                            <span class="heading-2xs">{{ $fav['name'] }}</span>
                                            <span class="text-sm">{{ \App\Support\Money::rupiah($fav['price']) }}</span>
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                    </template>
                </div>
            </div>

            {{-- menu HP: struktur, kelas, dan perilaku disalin dari menu HP rujukan yang DIBUKA dan dibaca markup-nya
                 (16 Okt 2026). Panel mulai di bawah header (pt-38 = 152 px) dan header tetap di atasnya, jadi tombol
                 toggle (X) selalu terlihat; dulu panel menutupi header sehingga tombol tutupnya tersembunyi di belakang
                 ikon hamburger yang hanya bisa membuka. x-trap.inert.noscroll: focus terkunci di panel, halaman di
                 belakang tidak ikut tergulir; tombol "Tutup menu" sr-only untuk keyboard (header di luar trap) --}}
            <nav id="menu-hp" class="fixed z-40 top-0 pt-38 bottom-0 inset-x-0 bg-cream-200 overflow-y-auto lg:hidden" aria-label="Menu HP"
                 x-show="menu" x-cloak x-trap.inert.noscroll.noautofocus="menu" x-data="{ sub: false }" x-effect="if (! menu) sub = false"
                 x-transition:enter="transition ease-out duration-300" x-transition:enter-start="opacity-0 -translate-x-full" x-transition:enter-end="opacity-100 translate-x-0"
                 x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100 translate-x-0" x-transition:leave-end="opacity-0 -translate-x-full">
                <div class="relative px-gutter w-full h-full overflow-hidden">
                    {{-- isi menu baru dirender saat pertama dibuka (lalu tetap ada untuk animasi tutup), link-nya :href tanpa href di
                         HTML awal: seluruh isinya kembar dengan menu desktop, body, dan footer, jadi perayap menghitung 13 anchor
                         text kembar (Seobility 22 Okt 2026). Tombol "Tutup menu" di bawah tetap di luar template, supaya x-trap
                         selalu punya satu elemen yang bisa di-focus --}}
                    <template x-if="menuDibuka">
                    <div class="overflow-auto h-full -mx-gutter px-gutter divide-y-2 divide-cream-500 *:pb-6 space-y-6 pb-16">
                        <ul class="space-y-4">
                            <li class="leading-none">
                                <a :href="@js(route('products.index'))" class="flex items-center space-x-2 py-2 text-xl font-medium leading-7 tracking-tight relative"
                                   x-ref="produkHp" x-on:click.prevent="sub = true" x-bind:aria-expanded="sub" aria-controls="menu-hp-produk">
                                    <span>Produk</span>
                                    <span class="flex items-center justify-center absolute right-0 top-0 w-11 h-11" aria-hidden="true"><x-ikon name="chevron-right" class="size-4" /></span>
                                </a>
                                <div id="menu-hp-produk" class="absolute top-0 h-full left-0 w-full z-50 bg-cream-200 pb-10 overflow-auto transition"
                                     x-show="sub" x-trap.inert.noautofocus="sub" style="display: none"
                                     x-transition:enter-start="opacity-0 translate-x-4/5" x-transition:enter-end="opacity-100 translate-x-0"
                                     x-transition:leave-start="translate-x-0 opacity-100" x-transition:leave-end="opacity-0 translate-x-4/5">
                                    <div class="px-6 py-4 flex items-center space-x-2 bg-cream-200 sticky top-0">
                                        <button type="button" class="text-lg flex items-center gap-3 justify-start text-[0.9375rem] cursor-pointer"
                                                x-on:click="sub = false; $nextTick(() => $refs.produkHp.focus())">
                                            <x-ikon name="chevron-left" class="size-3.5" />Kembali
                                        </button>
                                    </div>
                                    <ul class="px-6 space-y-3 text-lg font-bold">
                                        @foreach ($navCategories as $cat)
                                            <li><a :href="@js(route('categories.show', $cat['slug']))" class="block py-2 text-base font-bold leading-[1.16em] tracking-tight">{{ $cat['name'] }}</a></li>
                                        @endforeach
                                        <li><a :href="@js(route('products.index'))" class="block py-2 text-base font-bold leading-[1.16em] tracking-tight">Semua camilan</a></li>
                                    </ul>
                                    @if ($navFavorites)
                                        <div class="border-t-2 border-cream-500 m-6"></div>
                                        <div class="px-6">
                                            <div class="text-xs uppercase font-bold text-primary/80 tracking-wider mb-4 pt-1">Favorit</div>
                                            <div class="space-y-3">
                                                @foreach ($navFavorites as $fav)
                                                    <a :href="@js(route('products.show', $fav['slug']))" class="flex items-center gap-4 p-4 bg-white border-2 border-cream-500 rounded-2xl hover:shadow-md transition">
                                                        @if ($fav['image'])
                                                            <img src="{{ $fav['image'] }}" alt="{{ $fav['name'] }}" aria-hidden="true" class="w-16 h-16 object-contain rounded-lg shrink-0" width="64" height="64" loading="lazy">
                                                        @endif
                                                        <span class="block">
                                                            @if (! empty($fav['category']))
                                                                <span class="tag tag-netral inline-flex items-center justify-center align-middle leading-none whitespace-nowrap min-h-[1.375rem] sm:min-h-[1.625rem] px-3 rounded-full text-[0.5625rem] font-semibold">{{ $fav['category'] }}</span>
                                                            @endif
                                                            <span class="block text-lg leading-[1.15] mt-2 font-bold">{{ $fav['name'] }}</span>
                                                            <span class="block text-sm mt-1">{{ \App\Support\Money::rupiah($fav['price']) }}</span>
                                                        </span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </li>
                            <li class="leading-none"><a :href="@js(route('page.fixed', 'tentang-kami'))" class="block py-2 text-xl font-medium leading-7 tracking-tight">Tentang kami</a></li>
                            <li class="leading-none"><a :href="@js(route('reseller'))" class="block py-2 text-xl font-medium leading-7 tracking-tight">Jadi reseller</a></li>
                        </ul>
                        <ul>
                            <li><a :href="@js(route('order.lookup'))" class="block py-2 text-sm leading-loose">Cek pesanan</a></li>
                            <li><a :href="@js(route('page.fixed', 'cara-pesan'))" class="block py-2 text-sm leading-loose">Cara pesan</a></li>
                            <li><a :href="@js(route('faq'))" class="block py-2 text-sm leading-loose">FAQ</a></li>
                            <li><a :href="@js(route('contact'))" class="block py-2 text-sm leading-loose">Kontak</a></li>
                        </ul>
                        <ul class="flex flex-col items-start space-y-4">
                            <li>
                                <button type="button" class="button button-primary-solid !tracking-tight !leading-none !normal-case !font-medium !text-base" x-on:click="menu = false; $store.keranjang.buka()">
                                    <x-ikon name="bag" class="size-5" /><span class="relative z-[1]">Lihat keranjang</span>
                                </button>
                            </li>
                        </ul>
                    </div>
                    </template>
                    <button type="button" x-on:click="menu = false" class="sr-only focus:not-sr-only focus:absolute focus:top-4 focus:right-4 focus:z-50 focus:bg-cream-900 focus:text-black focus:px-4 focus:py-2 focus:rounded">Tutup menu</button>
                </div>
            </nav>
        </div>
    </header>
    @endunless

    <main id="konten" class="flex-1 relative z-0">
        {{ $slot }}
    </main>

    @unless ($dalamApp)
        @include('shop.partials.footer')
    @endunless

    @include('shop.partials.keranjang-laci')

    {{-- Tombol WhatsApp melayang (rujukan Kartika Sari dan Amanda Brownies), di dalam landmark supaya pembaca layar
         tidak menemukannya di luar region (axe region). Tombol kembali ke atas (ujung footer) menumpuk tepat di atasnya:
         ubah posisi atau ukuran di sini = ubah juga di sana. data-melayang dipakai alat/uji/audit-section.mjs --}}
    {{-- di app: tombol WhatsApp ada di app bar native, jadi tombol melayang tidak dirender --}}
    @unless ($dalamApp)
    <aside aria-label="Chat WhatsApp" x-data="{ menuHp: false }" x-on:menu-hp.window="menuHp = $event.detail" x-show="! menuHp">
        <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" data-melayang
           class="fixed z-30 right-4 bottom-[calc(1rem+env(safe-area-inset-bottom))] lg:right-6 lg:bottom-6 size-14 rounded-full bg-wa text-white flex items-center justify-center shadow-[-2px_4px_0_0_#602A78] transition-transform duration-150 interactive:-translate-y-0.5">
            {{-- teks sr-only, bukan aria-label: perayap (Seobility "links without anchor text") hanya membaca isi link --}}
            <x-ikon name="whatsapp" class="size-8" /><span class="sr-only">Chat WhatsApp {{ $store['name'] }}</span>
        </a>
    </aside>
    @endunless

    {{ $scripts ?? '' }}
</body>
</html>
