{{--
    Katalog (rujukan: lesserevil.com/collections, bedah 16 Okt 2026): remah roti, judul display di tengah, bilah filter
    dengan tombol terapkan dan jumlah hasil, grid kartu 3 kolom (desktop) dan 2 kolom (HP), lalu strip kurir, kartu
    gelap, testimoni. Kartu ditambah harga dan tombol keranjang karena toko ini menjual langsung.
--}}
@php
    $allowNegative = (bool) \App\Support\Settings::get('stock.allow_negative', false);
    $judul = $activeCategory?->name ?? 'Semua camilan';
    // kategori punya alamat sendiri /kategori/{slug}; hasil pencarian noindex dan kanoniknya katalog
    $kanonik = $activeCategory && $search === '' ? route('categories.show', $activeCategory) : route('products.index');
    $judulPenuh = $activeCategory ? \App\Support\Seo::categoryTitle($activeCategory, $products) : \App\Support\Seo::catalogTitle($products);
    $deskripsi = $activeCategory ? \App\Support\Seo::categoryDescription($activeCategory, $products) : \App\Support\Seo::catalogDescription($products);
    $remah = $activeCategory
        ? [['Produk', route('products.index')], [$activeCategory->name, null]]
        : [['Produk', null]];
@endphp
<x-layouts.shop :full-title="$judulPenuh" :description="$deskripsi" :canonical="$kanonik" :noindex="$search !== ''"
                :jsonld="[\App\Support\StructuredData::collectionPage($judul, $kanonik, $deskripsi, $products)]">

    <x-shop.breadcrumb :items="$remah" />

    {{-- Judul (rujukan: h1 96px/700 di tengah, pita 339px dengan padding 48/48, tanpa paragraf; deskripsi cukup di meta) --}}
    <section class="container py-12 text-center">
        <h1 class="heading-display max-w-4xl mx-auto text-balance">{{ $activeCategory?->name ?? 'Camilan gurih dari Cilacap' }}</h1>
    </section>

    {{-- Bilah filter (rujukan: pilihan filter berjajar, tombol APPLY FILTERS, jumlah hasil di kanan) --}}
    <section class="container" aria-label="Saring produk">
        <form method="get" action="{{ route('products.index') }}" class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6" role="search">
            <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                <div class="relative">
                    <label for="filter-kategori" class="sr-only">Kategori</label>
                    <select id="filter-kategori" name="kategori" class="appearance-none bg-transparent pr-6 py-2 text-base cursor-pointer focus:outline-2 focus:outline-primary rounded">
                        <option value="">Semua kategori</option>
                        @foreach ($categories as $cat)
                            <option value="{{ $cat->slug }}" @selected($activeCategory?->id === $cat->id)>{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    <x-ikon name="chevron-down" class="size-3.5 absolute right-0 top-1/2 -translate-y-1/2 pointer-events-none" />
                </div>
                <div class="relative">
                    <label for="filter-cari" class="sr-only">Cari camilan</label>
                    <input id="filter-cari" type="search" name="cari" value="{{ $search }}" placeholder="Cari camilan" maxlength="60"
                           class="field !py-2 !rounded-full w-52 sm:w-60">
                </div>
                <button type="submit" class="button button-primary-solid !py-3.5 !px-5 !text-sm !gap-2">Terapkan</button>
                @if ($activeCategory || $search !== '')
                    <a href="{{ route('products.index') }}" class="text-sm font-medium underline interactive:no-underline">Hapus filter</a>
                @endif
            </div>
            <p class="text-sm" aria-live="polite">{{ $products->count() }} produk</p>
        </form>
    </section>

    {{-- Grid kartu --}}
    <section class="container pt-2 pb-12 lg:pb-20" aria-labelledby="judul-daftar">
        <h2 id="judul-daftar" class="sr-only">Daftar produk {{ $judul }}</h2>
        @if ($products->isEmpty())
            <div class="max-w-xl mx-auto text-center py-16 space-y-5">
                <p class="heading-sm">Belum ada camilan yang cocok</p>
                <p class="body-lg">
                    @if ($search !== '')
                        Tidak ada produk dengan nama "{{ $search }}". Coba kata lain, atau lihat semua camilan.
                    @else
                        Kategori ini belum punya produk. Lihat camilan lain dulu, ya.
                    @endif
                </p>
                <div class="flex flex-wrap justify-center gap-4 pt-2">
                    <a href="{{ route('products.index') }}" class="button button-primary"><span>Lihat semua camilan</span></a>
                    <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="button button-white"><x-ikon name="whatsapp" class="size-5" /><span>Tanya lewat WhatsApp</span></a>
                </div>
            </div>
        @else
            <ul class="grid grid-cols-2 lg:grid-cols-3 gap-x-4 md:gap-x-gutter gap-y-10 lg:gap-y-14">
                @foreach ($products as $product)
                    <li class="flex">
                        <x-shop.product-card :product="$product" :available="$available[$product->id] ?? null" :allow-negative="$allowNegative" heading-tag="h3" class="w-full" />
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    <x-shop.courier-strip />
    <x-shop.reseller-card />
    <x-shop.testimonials />
</x-layouts.shop>
