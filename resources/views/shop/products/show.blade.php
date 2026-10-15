{{--
    Halaman produk (rujukan: lesserevil.com/products, bedah 16 Okt 2026): remah roti; kiri galeri (foto utama tanpa kartu,
    ubin foto berwarna rasa, kartu komposisi), kanan judul 56px, deskripsi, pilihan camilan, tombol gradasi penuh,
    accordion, kartu izin; lalu baris ikon, kartu gelap, kartu split gradasi, testimoni, produk lain, strip kurir.
    Ulasan bintang rujukan tidak disalin (toko ini belum punya ulasan yang bisa dibuktikan).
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
    $deskripsiMeta = $product->seo_description ?: \Illuminate\Support\Str::limit(trim(($product->tagline ? $product->tagline.'. ' : '').$product->description), 155);
@endphp
<x-layouts.shop :title="$product->seo_title ?: $product->name" :description="$deskripsiMeta" :image="$product->image_url"
                :canonical="route('products.show', $product)">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'sku' => $product->sku,
            'image' => $product->imageUrls(),
            'description' => \Illuminate\Support\Str::limit(strip_tags((string) $product->description), 500),
            'brand' => ['@type' => 'Brand', 'name' => $store['name']],
            'category' => $product->category?->name,
            'offers' => [
                '@type' => 'Offer',
                'url' => route('products.show', $product),
                'priceCurrency' => 'IDR',
                'price' => (int) $product->price,
                'availability' => $habis ? 'https://schema.org/OutOfStock' : 'https://schema.org/InStock',
                'itemCondition' => 'https://schema.org/NewCondition',
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    </x-slot:head>

    <x-shop.breadcrumb :items="[['Produk', route('products.index')], ...($product->category ? [[$product->category->name, route('products.index', ['kategori' => $product->category->slug])]] : []), [$product->name, null]]" />

    {{-- wadah 1304 px di 1440 seperti blok produk rujukan (gutter 68 px) --}}
    <section class="container xl:px-[4.25rem] pb-12 lg:pb-16" aria-label="{{ $product->name }}">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-y-8 lg:gap-x-gutter">
            {{-- KIRI: galeri --}}
            <div class="lg:col-span-7 space-y-gutter order-2 lg:order-1">
                <div class="flex justify-center rounded-[1.25rem] overflow-hidden">
                    @if ($product->image_url)
                        <img src="{{ $product->image_url }}" alt="{{ $product->name }}, kemasan kantong zip Teh Erma Snack" width="1200" height="1200" fetchpriority="high"
                             class="w-full max-w-[34rem] h-auto object-contain mix-blend-multiply">
                    @endif
                </div>
                @if ($galeri->isNotEmpty())
                    <div class="grid grid-cols-2 gap-4 lg:gap-gutter">
                        @foreach ($galeri as $i => $foto)
                            <div class="relative rounded-[1.25rem] overflow-hidden aspect-[1/1.18]" style="background-color: {{ $warna['hex'] }}">
                                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($foto) }}" alt="{{ $product->name }}, foto {{ $i + 2 }}" loading="lazy"
                                     class="size-full object-cover">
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

            {{-- KANAN: info dan beli (lengket saat galeri digulir di desktop) --}}
            <div class="lg:col-start-8 lg:col-span-5 xl:col-start-8 xl:col-span-4 xl:pl-6 order-1 lg:order-2">
                <div class="lg:sticky lg:top-8 space-y-6" x-data="{ qty: {{ $habis ? 0 : 1 }}, max: {{ $maxQty }} }">
                    <div class="space-y-4">
                        @if ($product->category)
                            <a href="{{ route('products.index', ['kategori' => $product->category->slug]) }}" class="tag {{ $warna['tag'] }} inline-flex items-center rounded-full px-3 min-h-[1.625rem] text-[0.625rem] font-semibold">{{ $product->category->name }}</a>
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
                                    <img src="{{ $product->image_url }}" alt="" class="absolute left-3 top-1/2 -translate-y-1/2 size-11 rounded-xl object-cover pointer-events-none">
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
                          x-on:submit.prevent="if (qty > 0) Livewire.dispatch('cart-add', { productId: {{ $product->id }}, qty: qty })">
                        @csrf
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <div class="flex items-center justify-between gap-4">
                            <span class="label !mb-0" id="label-jumlah">Jumlah</span>
                            <div class="inline-flex items-center rounded-full border-2 border-primary bg-white" role="group" aria-labelledby="label-jumlah">
                                <button type="button" class="size-11 flex items-center justify-center rounded-full disabled:opacity-30" x-on:click="qty = Math.max(1, qty - 1)" x-bind:disabled="qty <= 1" aria-label="Kurangi">
                                    <x-ikon name="minus" class="size-4" />
                                </button>
                                <input type="number" name="qty" min="1" x-bind:max="max" x-model.number="qty" inputmode="numeric" aria-label="Jumlah bungkus"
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

                    {{-- accordion (rujukan: Ingredients, Nutrition Facts, Product Testing; garis bawah 1px, ikon plus) --}}
                    <div class="divide-y divide-primary/20 border-y border-primary/20" x-data="{ buka: null }">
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
                            <div>
                                <h2>
                                    <button type="button" class="w-full flex items-center justify-between py-4 text-left text-base font-medium"
                                            x-on:click="buka = buka === '{{ $kunci }}' ? null : '{{ $kunci }}'"
                                            x-bind:aria-expanded="buka === '{{ $kunci }}'" aria-controls="panel-{{ $kunci }}">
                                        <span>{{ $judulPanel }}</span>
                                        <x-ikon name="plus" class="size-4 transition-transform duration-200" x-bind:class="buka === '{{ $kunci }}' && 'rotate-45'" />
                                    </button>
                                </h2>
                                <div id="panel-{{ $kunci }}" class="rte body-sm pb-5" x-show="buka === '{{ $kunci }}'" x-collapse x-cloak>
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
                                            <p>Bayar lewat QRIS, transfer bank (virtual account), atau e-wallet. Pembayaran diproses Midtrans, jadi data kartu dan rekeningmu tidak disimpan di toko ini.</p>
                                            <p><a href="{{ route('page.fixed', 'cara-pesan') }}">Lihat cara pesan</a></p>
                                            @break
                                    @endswitch
                                </div>
                            </div>
                        @endforeach
                    </div>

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
                    <img src="{{ asset('img/desain/kartu-semua.webp') }}" alt="Aneka camilan Teh Erma Snack dalam kantong zip" loading="lazy" class="absolute inset-0 size-full object-cover">
                </div>
                <div class="relative bg-linear-to-r from-gradient-start to-gradient-end px-6 py-12 md:px-12 lg:px-16 flex flex-col justify-center gap-6">
                    <x-ikon name="sparkle" class="size-4 text-white absolute top-8 left-8" />
                    <h2 id="judul-kenalan" class="heading-lg">Camilan rumahan, dikemas rapi</h2>
                    <div class="body-lg max-w-lg"><p>{{ \App\Support\Settings::get('store.description') }}</p></div>
                    <div>
                        <a href="{{ route('page.fixed', 'tentang-kami') }}" class="button button-white"><span class="relative z-[1]">Kenalan dengan kami</span></a>
                    </div>
                </div>
            </div>
        </div>
    </section>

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
</x-layouts.shop>
