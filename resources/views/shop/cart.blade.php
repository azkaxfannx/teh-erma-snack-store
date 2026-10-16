{{-- Halaman keranjang (juga tujuan saat checkout dibuka dengan keranjang kosong). Isinya dirender Alpine dari store
     "keranjang" yang sama dengan laci, jadi ubah jumlah dan hapus terlihat seketika tanpa memuat ulang halaman
     (heuristic STANDAR BF). Baris versi server tampil sebelum Alpine siap dan menjadi cadangan tanpa JavaScript. --}}
<x-layouts.shop title="Keranjang" :noindex="true">
    <x-shop.breadcrumb :items="[['Keranjang', null]]" />

    <section class="container pb-16 lg:pb-24" x-data>
        <h1 class="heading-xl text-center pb-10 lg:pb-14">Keranjang</h1>

        @if (session('status'))
            <p class="max-w-3xl mx-auto mb-8 rounded-2xl bg-accent-200 px-5 py-4 font-medium" role="status">{{ session('status') }}</p>
        @endif

        <div class="max-w-lg mx-auto text-center space-y-5 py-8" x-show="$store.keranjang.kosong" @unless ($quote->isEmpty()) style="display: none" @endunless>
            <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" alt="" width="256" height="256" class="size-24 rounded-full mx-auto">
            <p class="heading-xs">Keranjangmu masih kosong</p>
            <p class="body-md">Pilih camilan dulu, nanti ongkirnya dihitung di checkout.</p>
            <a href="{{ route('products.index') }}" class="button button-primary"><x-ikon name="sparkle" class="size-3" /><span>Lihat camilan</span><x-ikon name="sparkle" class="size-3" /></a>
        </div>

        <div class="grid lg:grid-cols-12 gap-gutter" x-show="! $store.keranjang.kosong" @if ($quote->isEmpty()) style="display: none" @endif>
            <div class="lg:col-span-7 xl:col-span-8">
                <div role="status" aria-live="polite">
                    <p class="mb-4 rounded-2xl bg-accent-200 px-4 py-3 text-sm font-medium" x-show="$store.keranjang.pesan" x-text="$store.keranjang.pesan"></p>
                </div>
                <ul class="divide-y-2 divide-cream-500 border-y-2 border-cream-500" role="list">
                    @foreach ($quote->lines as $line)
                        {{-- baris server: tampil sampai Alpine siap (lalu diganti baris store di bawah), tetap ada tanpa JavaScript --}}
                        <li class="flex gap-4 py-4" x-init="$el.remove()">
                            <a href="{{ route('products.show', $line->product) }}" class="shrink-0 size-24 rounded-2xl bg-cream-500 overflow-hidden" tabindex="-1" aria-hidden="true">
                                @if ($line->product->image_url)<img src="{{ $line->product->thumbUrl() }}" alt="" width="96" height="96" class="size-full object-cover" loading="lazy">@endif
                            </a>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-start justify-between gap-3">
                                    <a href="{{ route('products.show', $line->product) }}" class="py-1 -my-1 font-bold leading-tight interactive:underline">{{ $line->product->name }}</a>
                                    <span class="font-bold whitespace-nowrap tabular-nums">{{ \App\Support\Money::rupiah($line->lineTotal) }}</span>
                                </div>
                                <div class="text-sm text-night-sky-300 mt-1">{{ $line->qty }} x {{ \App\Support\Money::rupiah($line->unitPrice) }}</div>
                            </div>
                        </li>
                    @endforeach
                    <template x-for="item in $store.keranjang.items" :key="item.id">
                        @include('shop.partials.baris-keranjang', ['ukuran' => 'size-24'])
                    </template>
                </ul>
            </div>
            <aside class="lg:col-span-5 xl:col-span-4">
                <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-4 lg:sticky lg:top-8">
                    <div class="flex justify-between gap-3 text-lg">
                        <span>Subtotal (<span x-text="$store.keranjang.jumlah">{{ $quote->itemCount }}</span> bungkus)</span>
                        <span class="font-bold tabular-nums" x-text="$rupiah($store.keranjang.subtotal)">{{ \App\Support\Money::rupiah($quote->subtotal) }}</span>
                    </div>
                    <p class="text-sm">Ongkir dihitung di checkout sesuai alamat dan kurir yang kamu pilih.</p>
                    <a href="{{ route('checkout') }}" class="button button-primary w-full" x-on:click="$store.keranjang.pergi($event, $el.href)"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Checkout</span><x-ikon name="sparkle" class="size-3" /></a>
                    {{-- py-1 -my-1: area tekan 28 px, posisi teks tetap. relative WAJIB: tombol Checkout di atasnya inline-flex
                         (margin tidak collapse), jadi 4 px teratas link bertumpuk dengan line box tombol dan tanpa relative
                         bagian itu tidak menerima klik (elementFromPoint memulangkan kartu, 16 Okt 2026) --}}
                    <a href="{{ route('products.index') }}" class="relative block py-1 -my-1 text-center text-sm font-medium underline underline-offset-4">Lanjut belanja</a>
                </div>
            </aside>
        </div>
    </section>
</x-layouts.shop>
