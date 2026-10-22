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
<x-layouts.shop :full-title="$judulPenuh" :judul-app="$activeCategory?->name ?? 'Semua camilan'" :description="$deskripsi" :canonical="$kanonik" :noindex="$search !== ''"
                :jsonld="[\App\Support\StructuredData::collectionPage($judul, $kanonik, $deskripsi, $products)]">

    <x-shop.breadcrumb :items="$remah" />

    {{-- Judul (rujukan: h1 96px/700 di tengah, padding 48/48, lalu subjudul body-xl 22px berjarak 32px; dibedah ulang 16 Okt
         2026 malam, bedah pertama siang itu belum memuat subjudul). Subjudul kategori = deskripsi isian owner kalau pendek,
         selain itu satu kalimat umum tanpa klaim angka --}}
    @php
        $deskripsiKategori = trim(strip_tags((string) $activeCategory?->description));
        // "gurih" = kata H1 katalog ("Camilan gurih dari Cilacap"), wajib muncul juga di isi (Seobility 22 Okt 2026)
        $subjudul = $deskripsiKategori !== '' && mb_strlen($deskripsiKategori) <= 140 ? $deskripsiKategori : 'Temukan camilan gurih favoritmu, lalu pesan langsung dari sini.';
    @endphp
    <section class="container py-12 text-center">
        <h1 class="heading-display max-w-4xl mx-auto text-balance">{{ $activeCategory?->name ?? 'Camilan gurih dari Cilacap' }}</h1>
        <p class="body-xl relative mt-8 max-w-3xl mx-auto text-balance">{{ $subjudul }}</p>
    </section>

    {{-- Bilah filter dan grid (rujukan: pilihan filter berjajar, jumlah hasil di kanan). Kata cari menyaring kartu di
         browser saat diketik dan alamatnya ikut ?cari= (bisa dibagikan); kategori pindah ke halaman kategorinya sendiri.
         Tanpa JavaScript, form GET biasa dengan tombol Terapkan tetap jalan (heuristic STANDAR BF). --}}
    <div x-data="{
            cari: @js($search),
            nama: @js($products->mapWithKeys(fn ($p) => [$p->id => mb_strtolower($p->name)])),
            cocok(id) { const q = this.cari.trim().toLowerCase(); return q === '' || this.nama[id].includes(q) },
            get jumlah() { return Object.keys(this.nama).filter((id) => this.cocok(id)).length },
         }"
         x-init="$watch('cari', (q) => { const u = new URL(location.href); q.trim() ? u.searchParams.set('cari', q.trim()) : u.searchParams.delete('cari'); history.replaceState(null, '', u) })">
        <section class="container" aria-label="Saring produk">
            <form method="get" action="{{ route('products.index') }}" class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6" role="search" x-on:submit.prevent="$refs.cari.blur()">
                <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
                    <div class="relative">
                        <label for="filter-kategori" class="sr-only">Kategori</label>
                        <select id="filter-kategori" name="kategori" class="appearance-none bg-transparent pr-6 py-2 text-base cursor-pointer focus:outline-2 focus:outline-primary rounded" data-penanda="filter"
                                x-on:change="window.location.href = ($event.target.value ? @js($categories->mapWithKeys(fn ($c) => [$c->slug => route('categories.show', $c)])) [$event.target.value] : @js(route('products.index'))) + (cari.trim() ? '?cari=' + encodeURIComponent(cari.trim()) : '')">
                            <option value="">Semua kategori</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->slug }}" @selected($activeCategory?->id === $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <x-ikon name="chevron-down" class="size-3.5 absolute right-0 top-1/2 -translate-y-1/2 pointer-events-none" />
                    </div>
                    <div class="relative">
                        <label for="filter-cari" class="sr-only">Cari camilan</label>
                        <input id="filter-cari" type="search" name="cari" value="{{ $search }}" placeholder="Cari camilan" maxlength="60" enterkeyhint="search" data-penanda="filter"
                               class="field !py-2 !rounded-full w-52 sm:w-60" x-model="cari" x-ref="cari">
                    </div>
                    {{-- tombol hanya untuk tanpa JavaScript: dengan JavaScript saringannya sudah berlaku saat diketik --}}
                    <button type="submit" class="button button-primary-solid !py-3.5 !px-5 !text-sm !gap-2" x-init="$el.hidden = true">Terapkan</button>
                    {{-- py-1 -my-1: area tekan 28 px tanpa menambah tinggi baris yang terbungkus di HP --}}
                    <button type="button" class="py-1 -my-1 text-sm font-medium underline interactive:no-underline" x-show="cari.trim() !== ''" x-on:click="cari = ''; $refs.cari.focus()" @if ($search === '') style="display: none" @endif>Hapus pencarian</button>
                    @if ($activeCategory)
                        <a href="{{ route('products.index') }}" class="py-1 -my-1 text-sm font-medium underline interactive:no-underline">Semua kategori</a>
                    @endif
                </div>
                <p class="text-sm" aria-live="polite"><span x-text="jumlah">{{ count($cocok) }}</span> produk</p>
            </form>
        </section>

        {{-- Grid kartu --}}
        <section class="container pt-2 pb-12 lg:pb-20" aria-labelledby="judul-daftar">
            <h2 id="judul-daftar" class="sr-only">Daftar produk {{ $judul }}</h2>
            <div class="max-w-xl mx-auto text-center py-16 space-y-5" x-show="jumlah === 0" @if (count($cocok) > 0) style="display: none" @endif>
                <p class="heading-sm">Belum ada camilan yang cocok</p>
                <p class="body-lg" x-show="cari.trim() !== ''" @if ($search === '') style="display: none" @endif>
                    Tidak ada produk dengan nama "<span x-text="cari.trim()">{{ $search }}</span>". Coba kata lain, atau lihat semua camilan.
                </p>
                <p class="body-lg" x-show="cari.trim() === ''" @if ($search !== '') style="display: none" @endif>Kategori ini belum punya produk. Lihat camilan lain dulu, ya.</p>
                <div class="flex flex-wrap justify-center gap-4 pt-2">
                    <a href="{{ route('products.index') }}" class="button button-primary"><span>Lihat semua camilan</span></a>
                    <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="button button-white"><x-ikon name="whatsapp" class="size-5" /><span>Tanya lewat WhatsApp</span></a>
                </div>
            </div>
            @if ($products->isNotEmpty())
                {{-- kelas grid rujukan persis (.collection-products): jarak baris 32/40/60 px di HP/sm/md ke atas --}}
                <ul class="grid grid-cols-2 lg:grid-cols-3 gap-x-4 sm:gap-gutter gap-y-8 sm:gap-y-10 md:gap-y-15">
                    @foreach ($products as $product)
                        <li class="flex" x-show="cocok({{ $product->id }})" @unless (in_array($product->id, $cocok, true)) style="display: none" @endunless>
                            <x-shop.product-card :product="$product" :available="$available[$product->id] ?? null" :allow-negative="$allowNegative" heading-tag="h3" class="w-full" />
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <x-shop.courier-strip />
    <x-shop.reseller-card />
    <x-shop.testimonials />
</x-layouts.shop>
