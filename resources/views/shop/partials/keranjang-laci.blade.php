{{-- Laci keranjang yang meluncur dari kanan, dipasang di layout toko. Isinya dirender Alpine dari store "keranjang"
     (resources/js/keranjang.js): tombol tambah di halaman mana pun memanggil $store.keranjang.tambah(...), laci terbuka
     seketika, dan perubahan dikirim ke server di belakang. --}}
<div x-data x-effect="document.documentElement.classList.toggle('overflow-hidden', $store.keranjang.terbuka)"
     x-on:keydown.escape.window="$store.keranjang.tutup()">
    <div class="fixed inset-0 z-[55] bg-primary/40" x-show="$store.keranjang.terbuka" x-cloak x-transition.opacity.duration.200ms x-on:click="$store.keranjang.tutup()" aria-hidden="true"></div>

    <aside class="fixed z-[56] top-0 right-0 h-dvh w-full max-w-[28rem] bg-cream-200 border-l-2 border-primary flex flex-col"
           x-show="$store.keranjang.terbuka" x-cloak
           x-transition:enter="transition transform duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition transform duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
           role="dialog" aria-modal="true" aria-labelledby="judul-keranjang" x-trap.noscroll="$store.keranjang.terbuka">
        <div class="flex items-center justify-between gap-4 px-6 py-5 border-b-2 border-cream-500">
            <h2 id="judul-keranjang" class="heading-sm !text-2xl">Keranjang <span class="text-night-sky-300 font-medium">(<span x-text="$store.keranjang.jumlah"></span>)</span></h2>
            <button type="button" class="size-12 rounded-full theme-border bg-accent flex items-center justify-center transition-colors interactive:bg-primary interactive:text-white" x-on:click="$store.keranjang.tutup()" aria-label="Tutup keranjang">
                <x-ikon name="close" class="size-5" />
            </button>
        </div>

        <div role="status" aria-live="polite">
            <p class="mx-6 mt-4 rounded-2xl bg-accent-200 px-4 py-3 text-sm font-medium" x-show="$store.keranjang.pesan" x-text="$store.keranjang.pesan"></p>
        </div>

        <div class="flex-1 flex flex-col items-center justify-center text-center px-8 gap-5" x-show="$store.keranjang.kosong">
            {{-- hiasan: alt untuk perayap, aria-hidden supaya pembaca layar langsung ke kalimat di bawahnya --}}
            <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" alt="Logo {{ $store['name'] }}" aria-hidden="true" width="256" height="256" loading="lazy" class="size-24 rounded-full opacity-90">
            <div>
                <p class="heading-xs">Keranjangmu masih kosong</p>
                <p class="body-sm mt-2">Pilih camilan favoritmu dulu, nanti ongkirnya dihitung di checkout.</p>
            </div>
            <a href="{{ route('products.index') }}" class="button button-primary">
                <x-ikon name="sparkle" class="size-3" /><span>Lihat camilan</span><x-ikon name="sparkle" class="size-3" />
            </a>
        </div>

        <ul class="flex-1 overflow-y-auto px-6 py-2 divide-y-2 divide-cream-500" role="list" x-show="! $store.keranjang.kosong">
            <template x-for="item in $store.keranjang.items" :key="item.id">
                @include('shop.partials.baris-keranjang', ['ukuran' => 'size-20'])
            </template>
        </ul>

        <div class="border-t-2 border-cream-500 px-6 pt-5 pb-[calc(1.5rem+env(safe-area-inset-bottom))] space-y-4 bg-cream-100" x-show="! $store.keranjang.kosong">
            <div class="flex items-center justify-between text-lg">
                <span class="font-medium">Subtotal</span>
                <span class="font-bold tabular-nums" x-text="$rupiah($store.keranjang.subtotal)"></span>
            </div>
            <p class="text-sm text-night-sky-400">Ongkir dihitung di halaman checkout sesuai alamat dan kurir yang kamu pilih.</p>
            <a href="{{ route('checkout') }}" class="button button-primary w-full" x-on:click="$store.keranjang.pergi($event, $el.href)">
                <x-ikon name="sparkle" class="size-3" /><span>Checkout</span><x-ikon name="sparkle" class="size-3" />
            </a>
            {{-- relative: lihat catatan "Lanjut belanja" di shop/cart.blade.php --}}
            <button type="button" class="relative block mx-auto py-1 -my-1 text-sm font-medium underline underline-offset-4" x-on:click="$store.keranjang.tutup()">Lanjut belanja</button>
        </div>
    </aside>
</div>
