{{--
    Halaman produk (rujukan: lesserevil.com/products, bedah 16 Okt 2026): remah roti; kiri galeri (foto utama tanpa kartu,
    ubin foto berwarna rasa, kartu komposisi), kanan judul 56px, deskripsi, pilihan camilan, tombol gradasi penuh,
    accordion, tombol bagikan, kartu izin; lalu baris ikon, kartu gelap, kartu split gradasi, ULASAN, testimoni, produk
    lain, strip kurir. Ulasan (baris bintang di atas judul dan section "Ulasan" sebelum produk lain, posisi rujukan) hanya
    dari pembeli lewat halaman pesanannya dan baru tampil kalau ada ulasan yang sudah ditayangkan admin (22 Okt 2026).
--}}
@php
    /** @var \App\Models\Product $product */
    $allowNegative = (bool) \App\Support\Settings::get('stock.allow_negative', false);
    $stok = $available[$product->id] ?? 0;
    $habis = ! $allowNegative && $stok <= 0;
    $maxQty = $allowNegative ? (int) \App\Support\Settings::get('checkout.max_qty_per_item', 200) : max(0, min($stok, (int) \App\Support\Settings::get('checkout.max_qty_per_item', 200)));
    $warna = \App\Support\CategoryColor::for($product->category?->slug);
    $galeri = collect($product->gallery ?? [])->filter()->values();
    $komposisi = collect(preg_split('/\s*,\s*/', (string) $product->ingredients))->filter()->values();
    $labelAlergen = fn (string $k): string => class_exists(\App\Support\Allergen::class) ? (\App\Support\Allergen::OPTIONS[$k] ?? $k) : $k;
    $alergen = collect($product->allergens ?? [])->map($labelAlergen)->values();
    $izin = $product->permits->filter(fn ($p) => $p->isValid())->sortBy(fn ($p) => $p->type->value)->values();
    $pilihan = \App\Models\Product::query()->visible()->get(['id', 'name', 'slug', 'image']);
    $waPesan = \App\Support\Phone::waLink($store['wa'], 'Halo '.$store['name'].', saya mau pesan '.$product->name.' ('.\App\Support\Money::rupiah($product->price).').');
    $prosesKirim = \App\Support\Settings::get('shipping.process_days');
    $gaItem = \App\Support\Analytics::item($product);
    // ulasan yang tayang: ringkasan (rata-rata, jumlah) dan 10 terbaru; data terstruktur memakai daftar yang SAMA dengan
    // yang terlihat (syarat review snippet Google)
    $ringkasanUlasan = $product->reviewSummary();
    $ulasan = $ringkasanUlasan ? $product->reviews()->published()->limit(10)->get() : collect();
@endphp
<x-layouts.shop :full-title="\App\Support\Seo::productTitle($product)" :description="\App\Support\Seo::productDescription($product)"
                :image="$product->image_url" :image-alt="$product->name.', '.$store['name']" og-type="product" :price="$product->price"
                :canonical="route('products.show', $product)" :jsonld="[\App\Support\StructuredData::product($product, ! $habis, $ulasan, $ringkasanUlasan)]"
                :bagikan-di-footer="false">

    <x-shop.breadcrumb :items="[['Produk', route('products.index')], ...($product->category ? [[$product->category->name, route('categories.show', $product->category)]] : []), [$product->name, null]]" />

    {{-- kelas blok produk rujukan persis (div.product, dibedah ulang 16 Okt 2026 malam): px-gutter lg:container, grid 1 kolom
         di HP (galeri DULU, lalu judul dan form), 2 kolom mulai 768, 12 kolom mulai 1280 (galeri 7, form 4, kolom 12
         kosong). Port lama memakai wadah 1304 px, lebar wadah yang paling sering muncul di halaman itu, bukan lebar blok
         produknya (1368 px), dan di HP menaruh foto di bawah form. Tanpa padding bawah seperti section produk rujukan (0/0):
         jarak ke baris ikon cukup padding atas section itu (48 px HP, 96 px desktop) --}}
    <section aria-label="{{ $product->name }}">
        <div class="px-gutter lg:container gap-gutter grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12">
            {{-- KIRI: galeri --}}
            <div class="xl:col-span-7 relative space-y-gutter">
                <div class="flex justify-center rounded-[1.25rem] overflow-hidden">
                    @if ($product->image_url)
                        {{-- foto ini LCP di HP (tampil paling atas seperti rujukan): srcset 600/800/asli, sizes = lebar kolomnya
                             (HP 100vw - 48px, 768 ke atas setengah layar, maksimal 544 px) --}}
                        @php $srcsetUtama = $product->mainImageSrcset(); @endphp
                        <img src="{{ $product->image_url }}" @if ($srcsetUtama) srcset="{{ $srcsetUtama }}" sizes="(min-width: 1200px) 544px, (min-width: 768px) 50vw, calc(100vw - 48px)" @endif
                             alt="{{ $product->name }}, kemasan kantong zip Teh Erma Snack" width="1200" height="1200" fetchpriority="high"
                             class="w-full max-w-[34rem] h-auto object-contain mix-blend-multiply">
                    @endif
                </div>
                @if ($galeri->isNotEmpty())
                    <div class="grid grid-cols-2 gap-4 lg:gap-gutter">
                        @foreach ($galeri as $i => $foto)
                            <div class="relative rounded-[1.25rem] overflow-hidden aspect-[1/1.18]" style="background-color: {{ $warna['hex'] }}">
                                @php $srcsetFoto = $product->imageSrcset($foto); @endphp
                                <img src="{{ $product->thumbUrl($foto) }}" @if ($srcsetFoto) srcset="{{ $srcsetFoto }}" sizes="(min-width: 1024px) 28vw, 46vw" @endif
                                     alt="{{ $product->name }}, foto {{ $i + 2 }}" loading="lazy" class="size-full object-cover">
                            </div>
                        @endforeach
                    </div>
                @endif
                @if ($komposisi->isNotEmpty())
                    <div class="rounded-[1.25rem] bg-cream-500 p-6 md:p-12 space-y-4">
                        <h2 class="heading-2xs">Isinya apa saja?</h2>
                        <ul class="space-y-3">
                            @foreach ($komposisi as $bahan)
                                <li class="flex items-center gap-4 rounded-2xl bg-cream-200 px-5 py-4 lg:py-5">
                                    <x-ikon name="sparkle" class="size-4 shrink-0 text-accent" />
                                    <span class="text-lg lg:text-xl font-bold leading-tight">{{ \Illuminate\Support\Str::ucfirst($bahan) }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </div>

            {{-- KANAN: info dan beli, lengket saat galeri digulir mulai 768 (kelas .product-form-section rujukan) --}}
            <div class="md:self-start md:sticky md:pl-1 md:inset-x-0 md:top-0 xl:col-span-4">
                <div class="space-y-4 lg:space-y-6" x-data="{ qty: {{ $habis ? 0 : 1 }}, max: {{ $maxQty }} }">
                    <div class="space-y-4">
                        @if ($product->category)
                            {{-- sr-only "Kategori": nama kategori yang sama juga link di remah roti (anchor text kembar) --}}
                            <a href="{{ route('categories.show', $product->category) }}" class="tag {{ $warna['tag'] }} inline-flex items-center rounded-full px-3 min-h-[1.625rem] text-[0.625rem] font-semibold"><span class="sr-only">Kategori </span>{{ $product->category->name }}</a>
                        @endif
                        @if ($ringkasanUlasan)
                            {{-- baris bintang tepat di atas judul, menuju section ulasan (rujukan: "Rated 4.7 out of 5 stars
                                 1.860 Reviews", 15/18 px, bintang 86x17) --}}
                            <a href="#ulasan" class="flex items-center gap-2 text-[15px] lg:text-lg leading-6 w-fit">
                                <x-shop.bintang :nilai="$ringkasanUlasan['rata']" ukuran="size-[17px]" />
                                <span class="underline underline-offset-2">{{ $ringkasanUlasan['jumlah'] }} ulasan</span>
                            </a>
                        @endif
                        <h1 class="heading-lg text-balance">{{ $product->name }}</h1>
                        <div class="flex items-baseline flex-wrap gap-x-3 gap-y-1">
                            <p class="text-3xl lg:text-4xl font-bold tracking-tight">{{ \App\Support\Money::rupiah($product->price) }}</p>
                            @if ($product->compare_at_price && $product->compare_at_price > $product->price)
                                <p class="text-lg line-through text-night-sky-300"><span class="sr-only">Harga sebelumnya</span>{{ \App\Support\Money::rupiah($product->compare_at_price) }}</p>
                            @endif
                            <p class="text-sm text-night-sky-300">per bungkus @if ($product->net_weight_gram) &middot; isi {{ $product->net_weight_gram }} gram @endif</p>
                        </div>
                        @if ($product->tagline)
                            <p class="body-lg font-medium">{{ $product->tagline }}</p>
                        @endif
                        @if ($product->description)
                            <div class="body-md">{!! nl2br(e($product->description)) !!}</div>
                        @endif
                    </div>

                    {{-- pilih camilan lain (rujukan: "CHOOSE YOUR FLAVOR", kotak putih 70px radius 16 bergaris krem) --}}
                    @if ($pilihan->count() > 1)
                        <div>
                            <label for="pilih-camilan" class="label">Pilih camilan</label>
                            <div class="relative">
                                @if ($product->image_url)
                                    <img src="{{ $product->thumbUrl() }}" alt="{{ $product->name }}" aria-hidden="true" width="44" height="44" class="absolute left-3 top-1/2 -translate-y-1/2 size-11 rounded-xl object-cover pointer-events-none">
                                @endif
                                <select id="pilih-camilan" class="appearance-none w-full h-[4.375rem] rounded-2xl bg-white border-2 border-cream-500 pl-[4.25rem] pr-12 text-lg font-semibold cursor-pointer focus:outline-none focus:border-primary"
                                        x-on:change="window.location.href = $event.target.value">
                                    @foreach ($pilihan as $opsi)
                                        <option value="{{ route('products.show', $opsi->slug) }}" @selected($opsi->id === $product->id)>{{ $opsi->name }}</option>
                                    @endforeach
                                </select>
                                <x-ikon name="chevron-down" class="size-4 absolute right-5 top-1/2 -translate-y-1/2 pointer-events-none" />
                            </div>
                        </div>
                    @endif

                    {{-- jumlah dan tombol keranjang (rujukan: tombol gradasi 68px selebar kolom, huruf besar, dua ikon) --}}
                    <form action="{{ route('cart.add') }}" method="post" class="space-y-4"
                          x-on:submit.prevent="if (qty > 0) $store.keranjang.tambah({{ \Illuminate\Support\Js::from(\App\Support\Cart::itemData($product, $stok)) }}, qty)">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="flex items-center justify-between gap-4">
                            <span class="label !mb-0" id="label-jumlah">Jumlah</span>
                            <div class="inline-flex items-center rounded-full border-2 border-primary bg-white" role="group" aria-labelledby="label-jumlah">
                                <button type="button" class="size-11 flex items-center justify-center rounded-full disabled:opacity-30" x-on:click="qty = Math.max(1, qty - 1)" x-bind:disabled="qty <= 1" aria-label="Kurangi">
                                    <x-ikon name="minus" class="size-4" />
                                </button>
                                <input type="number" name="qty" min="1" x-bind:max="max" x-model.number="qty" inputmode="numeric" aria-label="Jumlah bungkus" data-penanda="bawaan"
                                       class="w-12 text-center text-lg font-bold bg-transparent [appearance:textfield] [&::-webkit-inner-spin-button]:appearance-none [&::-webkit-outer-spin-button]:appearance-none"
                                       x-on:change="qty = Math.min(max, Math.max(1, parseInt(qty) || 1))" @disabled($habis)>
                                <button type="button" class="size-11 flex items-center justify-center rounded-full disabled:opacity-30" x-on:click="qty = Math.min(max, qty + 1)" x-bind:disabled="qty >= max" aria-label="Tambah">
                                    <x-ikon name="plus" class="size-4" />
                                </button>
                            </div>
                        </div>
                        <button type="submit" class="button button-primary w-full" @disabled($habis)>
                            <x-ikon name="plus" class="size-3.5" /><span class="relative z-[1]">{{ $habis ? 'Stok habis' : 'Tambah ke keranjang' }}</span><x-ikon name="plus" class="size-3.5" />
                        </button>
                        <p class="text-sm text-center">
                            @if ($habis)
                                Stok sedang kosong. <a href="{{ $waPesan }}" target="_blank" rel="noopener" class="font-bold underline">Tanya kapan ada lagi lewat WhatsApp</a>
                            @elseif (! $allowNegative && $stok <= $product->min_stock)
                                Sisa {{ $stok }} bungkus, siap dikirim {{ $prosesKirim }}.
                            @else
                                Siap dikirim {{ $prosesKirim }}.
                            @endif
                        </p>
                    </form>
                    <a href="{{ $waPesan }}" target="_blank" rel="noopener" class="button button-white w-full">
                        <x-ikon name="whatsapp" class="size-5" /><span class="relative z-[1]">Pesan lewat WhatsApp</span>
                    </a>

                    {{-- accordion, rule rujukan (main-kb69Fjcd.css, dibaca 16 Okt 2026): tiap item garis BAWAH 1px warna teks 20
                         persen, item berikutnya margin-top -1.25rem di atas jarak 24px (celah 4px), TANPA garis di atas item
                         pertama, judul 16px tebal 400. Dulu divide-y + border-y: garis atas ekstra, jarak 57 lawan 61px --}}
                    <div class="space-y-1" x-data="{ buka: null }">
                        @php
                            $panel = [];
                            if ($komposisi->isNotEmpty() || $alergen->isNotEmpty() || $product->may_contain) {
                                $panel['komposisi'] = 'Komposisi dan alergen';
                            }
                            $panel['simpan'] = 'Berat dan masa simpan';
                            $panel['kirim'] = 'Pengiriman';
                            $panel['bayar'] = 'Pembayaran';
                        @endphp
                        @foreach ($panel as $kunci => $judulPanel)
                            <div class="border-b border-primary/20">
                                <h2>
                                    <button type="button" class="w-full flex items-center justify-between py-4 text-left text-base"
                                            x-on:click="buka = buka === '{{ $kunci }}' ? null : '{{ $kunci }}'"
                                            x-bind:aria-expanded="buka === '{{ $kunci }}'" aria-controls="panel-{{ $kunci }}">
                                        <span>{{ $judulPanel }}</span>
                                        {{-- seperti rujukan: "+" saat tertutup, "-" saat terbuka (dulu plus diputar jadi silang) --}}
                                        <x-ikon name="plus" class="size-4" x-show="buka !== '{{ $kunci }}'" />
                                        <x-ikon name="minus" class="size-4" x-show="buka === '{{ $kunci }}'" x-cloak />
                                    </button>
                                </h2>
                                {{-- isi di kotak bertepi seperti isi akordeon rujukan (pb-4 > border border-cream-900 rounded-2xl p-4 text-sm) --}}
                                <div id="panel-{{ $kunci }}" class="pb-4" x-show="buka === '{{ $kunci }}'" x-collapse x-cloak>
                                    <div class="rte border border-cream-900 rounded-2xl p-4 text-sm">
                                    @switch($kunci)
                                        @case('komposisi')
                                            @if ($komposisi->isNotEmpty())<p><strong>Komposisi:</strong> {{ $product->ingredients }}</p>@endif
                                            @if ($alergen->isNotEmpty())<p><strong>Mengandung alergen:</strong> {{ $alergen->join(', ', ' dan ') }}.</p>@endif
                                            @if ($product->may_contain)<p><strong>Mungkin mengandung:</strong> {{ $product->may_contain }}</p>@endif
                                            @break
                                        @case('simpan')
                                            <ul>
                                                @if ($product->net_weight_gram)<li>Berat bersih {{ $product->net_weight_gram }} gram per bungkus</li>@endif
                                                <li>Berat kirim sekitar {{ $product->weight_gram }} gram per bungkus (isi dan kemasan)</li>
                                                @if ($product->shelf_life_days)<li>Tahan sekitar {{ $product->shelf_life_days }} hari sejak dibuat, kalau kemasan tertutup rapat</li>@endif
                                                <li>{{ $product->storage_instructions ?: 'Simpan di tempat kering dan sejuk, tutup lagi kantong zip-nya sesudah dibuka supaya tetap renyah.' }}</li>
                                            </ul>
                                            @break
                                        @case('kirim')
                                            <p>Pesanan dikemas dan dikirim {{ $prosesKirim }} sesudah pembayaran masuk. Ongkir dan pilihan kurir terlihat di halaman checkout sebelum kamu bayar.</p>
                                            @if (\App\Support\Settings::get('shipping.pickup_enabled', true))<p>Mau ambil sendiri di Cilacap? Pilih "Ambil sendiri" saat checkout, ongkirnya nol.</p>@endif
                                            <p><a href="{{ route('page.fixed', 'pengiriman') }}">Baca info pengiriman lengkap</a></p>
                                            @break
                                        @case('bayar')
                                            <p>Bayar lewat {{ \App\Support\Seo::paymentPhrase() }} di halaman pembayaran sesudah checkout. Data kartu dan rekeningmu tidak disimpan di toko ini.</p>
                                            <p><a href="{{ route('page.fixed', 'cara-pesan') }}">Lihat cara pesan</a></p>
                                            @break
                                    @endswitch
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <x-shop.bagikan :url="route('products.show', $product)" :judul="$product->name.' dari '.$store['name']" label="Bagikan camilan ini" konteks="camilan ini" />

                    {{-- kartu izin (rujukan: kartu merah muda berisi logo sertifikasi). Hanya izin yang tercatat dan masih berlaku. --}}
                    @if ($izin->isNotEmpty())
                        <div class="rounded-[1.25rem] bg-accent-200 p-6 grid grid-cols-1 sm:grid-cols-2 gap-4">
                            @foreach ($izin as $p)
                                <div>
                                    <p class="label !mb-1">{{ $p->type->getLabel() }}</p>
                                    <p class="font-bold">{{ $p->number }}</p>
                                    @if ($p->expires_at)<p class="text-xs">berlaku sampai {{ $p->expires_at->translatedFormat('d M Y') }}</p>@endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    <x-shop.why-us />
    <x-shop.reseller-card />

    {{-- Kartu split gradasi (rujukan: "We're rethinking what snacks can be": foto kiri, gradasi kanan, tombol putih) --}}
    <section class="py-12" aria-labelledby="judul-kenalan">
        <div class="container">
            <div class="grid lg:grid-cols-2 rounded-[1.25rem] overflow-hidden">
                <div class="relative min-h-80 lg:min-h-[35rem] bg-cream-500">
                    <img src="{{ \App\Support\Aset::url('img/desain/kartu-semua-600.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/kartu-semua.webp', [600], 1000) }}"
                         sizes="(min-width: 1024px) 50vw, 100vw" alt="Aneka camilan Teh Erma Snack dalam kantong zip" loading="lazy" class="absolute inset-0 size-full object-cover">
                </div>
                <div class="relative bg-linear-to-r from-gradient-start to-gradient-end px-6 py-12 md:px-12 lg:px-16 flex flex-col justify-center gap-6">
                    <x-ikon name="sparkle" class="size-4 text-white absolute top-8 left-8" />
                    <h2 id="judul-kenalan" class="heading-lg">Camilan pilihan, dikemas rapi</h2>
                    <div class="body-lg max-w-lg"><p>{{ \App\Support\Settings::get('store.description') }}</p></div>
                    <div>
                        <a href="{{ route('page.fixed', 'tentang-kami') }}" class="button button-white"><span class="relative z-[1]">Kenalan dengan kami</span></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Ulasan (rujukan: section judul "Reviews" 46/68 px lalu widget ulasan, sebelum "You might also like"). Ulasan asli dari
         pembeli (lewat halaman pesanannya, ditayangkan admin), sama persis dengan review di data terstruktur --}}
    @if ($ringkasanUlasan)
        <section id="ulasan" class="py-12 lg:py-16 scroll-mt-28" aria-labelledby="judul-ulasan">
            <div class="container space-y-8 lg:space-y-12">
                <div class="text-center space-y-4">
                    <h2 id="judul-ulasan" class="heading-xl">Ulasan</h2>
                    <p class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1">
                        <span class="text-xl font-bold tracking-tight">{{ \App\Models\ProductReview::formatNilai($ringkasanUlasan['rata']) }}</span>
                        <x-shop.bintang :nilai="$ringkasanUlasan['rata']" ukuran="size-5" />
                        <span class="text-sm">dari {{ $ringkasanUlasan['jumlah'] }} ulasan pembeli</span>
                    </p>
                </div>
                <ul class="grid gap-gutter md:grid-cols-2 lg:grid-cols-3" role="list">
                    @foreach ($ulasan as $u)
                        <li class="rounded-3xl bg-cream-500 p-6 lg:p-8 flex flex-col gap-4">
                            <x-shop.bintang :nilai="$u->rating" />
                            @if ($u->body)
                                <p class="body-md flex-1">{{ $u->body }}</p>
                            @endif
                            <div class="text-sm space-y-1">
                                <p><span class="font-bold">{{ $u->author_name }}</span> &middot; Pembeli terverifikasi</p>
                                {{-- night-sky-400: 5,25:1 di atas kartu krem (night-sky-300 cuma 3,94:1, axe color-contrast) --}}
                                <p class="text-night-sky-400"><time datetime="{{ ($u->published_at ?? $u->created_at)->toDateString() }}">{{ ($u->published_at ?? $u->created_at)->translatedFormat('d M Y') }}</time></p>
                            </div>
                        </li>
                    @endforeach
                </ul>
                @if ($ringkasanUlasan['jumlah'] > $ulasan->count())
                    <p class="text-center text-sm">Menampilkan {{ $ulasan->count() }} ulasan terbaru dari {{ $ringkasanUlasan['jumlah'] }}.</p>
                @endif
            </div>
        </section>
    @endif

    <x-shop.testimonials />

    {{-- Produk lain (rujukan: "You might also like", kartu koleksi dalam carousel) --}}
    @if ($related->isNotEmpty())
        <section class="py-12 lg:py-16 overflow-hidden" aria-labelledby="judul-lainnya">
            <div class="container space-y-8">
                <div class="flex flex-col md:flex-row md:items-center md:justify-between gap-4 text-center md:text-left">
                    <h2 id="judul-lainnya" class="heading-md">Kamu mungkin juga suka</h2>
                    <a class="button-text-large self-center" href="{{ route('products.index') }}">
                        <span class="relative z-[1]">Lihat semua camilan</span>
                        <x-wave-underline :width="159" />
                    </a>
                </div>
                <ul class="grid grid-cols-2 lg:grid-cols-4 gap-x-4 md:gap-x-gutter gap-y-10">
                    @foreach ($related as $item)
                        <li class="flex">
                            <x-shop.product-card :product="$item" :available="$available[$item->id] ?? null" :allow-negative="$allowNegative" heading-tag="h3" class="w-full" />
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    <x-shop.courier-strip id="judul-kurir-produk" />

    <x-slot:scripts>
        {{-- GA4 e-commerce: view_item (tanpa data pribadi); gtag hanya ada di production --}}
        <script>window.gtag && gtag('event', 'view_item', @js(['currency' => 'IDR', 'value' => (int) $product->price, 'items' => [$gaItem]]));</script>
    </x-slot:scripts>
</x-layouts.shop>
