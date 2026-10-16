{{-- Satu baris keranjang di dalam <template x-for="item in $store.keranjang.items">. Dipakai laci keranjang dan halaman
     /keranjang. Semua angka dihitung Alpine dari store, jadi tombol +/- dan Hapus terlihat seketika (heuristic STANDAR BF).
     $ukuran: kelas ukuran gambar. --}}
<li class="flex gap-4 py-4">
    <a :href="item.url" class="shrink-0 {{ $ukuran }} rounded-2xl bg-cream-500 overflow-hidden" tabindex="-1" aria-hidden="true">
        <template x-if="item.gambar"><img :src="item.gambar" alt="" width="96" height="96" class="size-full object-cover" loading="lazy" decoding="async"></template>
    </a>
    <div class="flex-1 min-w-0">
        <div class="flex items-start justify-between gap-3">
            {{-- py-1 -my-1: area tekan 28 px (WCAG 2.5.8) tanpa menggeser teks maupun tinggi baris --}}
            <a :href="item.url" class="py-1 -my-1 font-bold leading-tight interactive:underline" x-text="item.nama"></a>
            <span class="font-bold whitespace-nowrap tabular-nums" x-text="$rupiah(item.qty * item.harga)"></span>
        </div>
        <div class="text-sm text-night-sky-300 mt-1"><span x-text="$rupiah(item.harga)"></span> / bungkus</div>
        <div class="mt-3 flex items-center justify-between gap-3">
            <div class="inline-flex items-center rounded-full border-2 border-primary bg-white" role="group" :aria-label="'Jumlah ' + item.nama">
                <button type="button" class="size-9 flex items-center justify-center rounded-full interactive:bg-cream-500" x-on:click="$store.keranjang.turun(item.id)" :aria-label="(item.qty <= 1 ? 'Hapus ' : 'Kurangi ') + item.nama"><x-ikon name="minus" class="size-4" /></button>
                <span class="min-w-8 text-center font-bold tabular-nums" aria-live="polite" x-text="item.qty"></span>
                <button type="button" class="size-9 flex items-center justify-center rounded-full interactive:bg-cream-500" x-on:click="$store.keranjang.naik(item.id)" :aria-label="'Tambah ' + item.nama"><x-ikon name="plus" class="size-4" /></button>
            </div>
            <button type="button" class="py-1 text-sm underline underline-offset-4 interactive:no-underline" x-on:click="$store.keranjang.hapus(item.id)">Hapus</button>
        </div>
    </div>
</li>
