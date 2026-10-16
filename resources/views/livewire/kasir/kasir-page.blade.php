{{-- Layar kasir tablet. Satu komponen, beberapa layar: buka shift, jual, tunai, qris, lunas, tutup.
     Layar jual dan tunai diurus Alpine di browser (resources/js/kasir.js, heuristic STANDAR BF): tidak ada request saat
     menyaring, mencari, menambah, mengurangi, atau mengetik uang diterima. Penanda kolom dari rules() (STANDAR U). --}}
@php
    use App\Support\Money;
    use App\Support\Penanda;
    $shift = $this->shift;
    $order = $this->order;
    $payment = $this->payment;
    $allowNegative = (bool) \App\Support\Settings::get('stock.allow_negative', false);
@endphp
<div class="min-h-full flex flex-col" x-on:input="bersihkanGalat($event.target)">
    {{-- Bilah atas --}}
    <header class="flex items-center justify-between gap-4 px-4 lg:px-6 py-3 bg-primary text-white">
        <div class="flex items-center gap-3 min-w-0">
            <img src="{{ asset('img/logo-96.png') }}" alt="" class="size-10 rounded-full shrink-0">
            <div class="min-w-0">
                <p class="font-bold leading-tight truncate">Kasir {{ \App\Support\Settings::storeName() }}</p>
                <p class="text-xs text-white/80 truncate">
                    {{ auth()->user()->name }}
                    @if ($shift) &middot; shift dibuka {{ $shift->opened_at->translatedFormat('d M, H.i') }} @endif
                </p>
            </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @if ($shift && $screen === 'jual')
                <button type="button" wire:click="startClose" class="rounded-full border-2 border-white/70 px-4 py-2 text-sm font-bold">Tutup kasir</button>
            @endif
            <form method="post" action="{{ route('kasir.logout') }}">
                @csrf
                <button type="submit" class="rounded-full px-3 py-2 text-sm font-medium underline underline-offset-4">Keluar</button>
            </form>
        </div>
    </header>

    @if ($errorMessage)
        <div class="mx-4 lg:mx-6 mt-4 rounded-2xl border-2 border-[#b42318] bg-white px-4 py-3 font-medium text-[#b42318]" role="alert">{{ $errorMessage }}</div>
    @endif

    {{-- BELUM ADA SHIFT --}}
    @if (! $shift && $screen !== 'tutup')
        <main class="flex-1 flex items-center justify-center p-6">
            <form wire:submit="openShift" class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5" novalidate
                  x-data="{ kas: $wire.entangle('openingCash') }">
                <h1 class="heading-sm">Buka kasir</h1>
                <x-shop.keterangan-wajib />
                <div>
                    {{-- lokasi stok selalu terpilih (lokasi bawaan), jadi tanpa penanda --}}
                    <x-shop.label for="ks-lokasi" :penanda="Penanda::BAWAAN">Lokasi stok</x-shop.label>
                    <select id="ks-lokasi" wire:model="warehouseId" class="field" data-penanda="bawaan">
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}" @selected($warehouseId === $w->id)>{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-shop.label for="ks-awal" :penanda="$this->penanda('openingCash')">Uang di laci sekarang (kas awal)</x-shop.label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-2xl font-bold text-night-sky-300 pointer-events-none" aria-hidden="true">Rp</span>
                        <input id="ks-awal" type="text" inputmode="numeric" autocomplete="off" class="field !pl-14 text-2xl font-bold tabular-nums" placeholder="0" data-kolom="openingCash"
                               :value="angkaUang(kas)" x-on:input="kas = ketikUang($el)" x-on:keydown="lewatiTitik($event)"
                               @if ($this->wajib('openingCash')) aria-required="true" @endif @error('openingCash') aria-invalid="true" aria-describedby="galat-openingCash" @else aria-describedby="bantu-awal" @enderror>
                    </div>
                    @error('openingCash')<p id="galat-openingCash" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@else<p id="bantu-awal" class="mt-1.5 text-xs text-night-sky-300">Hitung uang di laci lalu tulis jumlahnya. Laci kosong: tulis 0.</p>@enderror
                </div>
                <button type="submit" class="button button-primary w-full"><span class="relative z-[1]">Mulai jualan</span></button>
            </form>
        </main>

    {{-- JUAL --}}
    @elseif ($screen === 'jual')
        <main class="flex-1 grid lg:grid-cols-[1fr_24rem] gap-4 p-4 lg:p-6 min-h-0"
              x-data="kasirJual({ produk: @js($this->produkData()), keranjang: @js((object) $cart), batasStok: @js(! $allowNegative) })">
            <h1 class="sr-only">Kasir: pilih produk</h1>
            <section class="space-y-4 min-w-0" aria-label="Produk">
                <div class="flex flex-wrap gap-2 items-center">
                    <label for="ks-cari" class="sr-only">Cari produk</label>
                    <input id="ks-cari" type="search" x-model="cari" placeholder="Cari nama atau SKU" class="field !rounded-full !py-2.5 max-w-xs" data-penanda="filter" autocomplete="off">
                    <button type="button" x-on:click="kategori = null" :aria-pressed="kategori === null" class="rounded-full px-4 py-2 text-sm font-bold border-2" :class="kategori === null ? 'border-primary bg-accent' : 'border-cream-900 bg-white'">Semua</button>
                    @foreach ($this->categories as $cat)
                        <button type="button" x-on:click="kategori = {{ $cat->id }}" :aria-pressed="kategori === {{ $cat->id }}" class="rounded-full px-4 py-2 text-sm font-bold border-2" :class="kategori === {{ $cat->id }} ? 'border-primary bg-accent' : 'border-cream-900 bg-white'">{{ $cat->name }}</button>
                    @endforeach
                </div>
                <ul class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                    @foreach ($this->products as $p)
                        @php
                            $stok = $this->stockMap[$p->id] ?? 0;
                        @endphp
                        <li wire:key="p-{{ $p->id }}" x-show="cocok({{ $p->id }})">
                            <button type="button" x-on:click="tambah({{ $p->id }})" :aria-disabled="habis({{ $p->id }})" @if (! $allowNegative && $stok <= 0) aria-disabled="true" @endif
                                    class="relative w-full text-left rounded-2xl bg-white border-2 border-cream-900 p-3 transition active:scale-[0.98] interactive:border-primary aria-disabled:opacity-40 aria-disabled:cursor-not-allowed">
                                <span class="block aspect-square rounded-xl bg-cream-500 overflow-hidden mb-2">
                                    @if ($p->image_url)<img src="{{ $p->thumbUrl() }}" alt="" class="size-full object-cover" loading="lazy" decoding="async">@endif
                                </span>
                                <span class="block font-bold leading-tight line-clamp-2">{{ $p->name }}</span>
                                <span class="flex items-center justify-between mt-1 text-sm">
                                    <span class="font-bold">{{ Money::rupiah($p->price) }}</span>
                                    <span class="{{ $stok <= 0 ? 'text-[#b42318]' : 'text-night-sky-300' }}">stok {{ $stok }}</span>
                                </span>
                                <span class="absolute top-2 right-2 min-w-7 h-7 px-2 rounded-full bg-primary text-white text-sm font-bold inline-flex items-center justify-center tabular-nums"
                                      x-show="jumlah({{ $p->id }}) > 0" x-text="jumlah({{ $p->id }})" style="display: none"></span>
                            </button>
                        </li>
                    @endforeach
                    <li class="col-span-full text-center py-12" x-show="jumlahTampil === 0" @if ($this->products->isNotEmpty()) style="display: none" @endif>Produk tidak ditemukan.</li>
                </ul>
            </section>

            <aside class="rounded-3xl bg-white theme-border flex flex-col min-h-[24rem] lg:max-h-[calc(100dvh-7rem)] lg:sticky lg:top-4" aria-label="Keranjang kasir">
                <div class="flex items-center justify-between px-5 pt-5 pb-3">
                    <h2 class="heading-2xs">Keranjang</h2>
                    <button type="button" x-on:click="kosongkan()" x-show="! kosong" class="text-sm underline underline-offset-4" style="display: none">Kosongkan</button>
                </div>
                <div role="status" aria-live="polite" class="px-5">
                    <p class="rounded-2xl bg-accent-200 px-4 py-2 text-sm font-medium" x-show="pesan" x-text="pesan" style="display: none"></p>
                </div>
                <ul class="flex-1 overflow-y-auto px-5 divide-y divide-cream-500">
                    <template x-for="r in rincian" :key="r.id">
                        <li class="py-3 flex items-center gap-3">
                            <div class="flex-1 min-w-0">
                                <p class="font-bold leading-tight truncate" x-text="r.nama"></p>
                                <p class="text-sm text-night-sky-300" x-text="$rupiah(r.harga)"></p>
                            </div>
                            <div class="inline-flex items-center rounded-full border-2 border-primary" role="group" :aria-label="'Jumlah ' + r.nama">
                                <button type="button" x-on:click="kurang(r.id)" class="size-9 flex items-center justify-center" :aria-label="(r.qty <= 1 ? 'Hapus ' : 'Kurangi ') + r.nama"><x-ikon name="minus" class="size-4" /></button>
                                <span class="min-w-7 text-center font-bold tabular-nums" x-text="r.qty"></span>
                                <button type="button" x-on:click="tambah(r.id)" class="size-9 flex items-center justify-center" :aria-label="'Tambah ' + r.nama"><x-ikon name="plus" class="size-4" /></button>
                            </div>
                            <p class="w-20 text-right font-bold tabular-nums" x-text="$rupiah(r.total)"></p>
                        </li>
                    </template>
                    <li class="py-10 text-center text-night-sky-300" x-show="kosong" @if ($cart !== []) style="display: none" @endif>Ketuk produk untuk menambah.</li>
                </ul>
                <div class="border-t-2 border-cream-500 p-5 space-y-3">
                    <div>
                        <x-shop.label for="ks-pembeli" :penanda="$this->penanda('customerName')">Nama pembeli</x-shop.label>
                        <input id="ks-pembeli" type="text" wire:model="customerName" maxlength="100" autocomplete="off" class="field !py-2.5"
                               @error('customerName') aria-invalid="true" aria-describedby="galat-customerName" @enderror>
                        @error('customerName')<p id="galat-customerName" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div class="flex items-baseline justify-between">
                        <span class="text-lg">Total</span>
                        <span class="text-3xl font-bold tracking-tight tabular-nums" x-text="$rupiah(total)">Rp0</span>
                    </div>
                    {{-- tombol bayar mati hanya saat keranjang kosong (tidak ada yang dibayar), alasannya tertulis di daftar --}}
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" x-on:click="bayar('tunai')" :disabled="kosong" wire:loading.attr="disabled" wire:target="checkout" class="button button-white w-full !px-3 !py-4"><span class="relative z-[1]">Tunai</span></button>
                        <button type="button" x-on:click="bayar('qris')" :disabled="kosong" wire:loading.attr="disabled" wire:target="checkout" class="button button-primary w-full !px-3 !py-4"><x-ikon name="qr" class="size-5" /><span class="relative z-[1]">QRIS</span></button>
                    </div>
                </div>
            </aside>
        </main>

    {{-- TUNAI: kembalian dan kekurangan dihitung di browser saat mengetik atau mengetuk nominal --}}
    @elseif ($screen === 'tunai' && $order)
        <main class="flex-1 flex items-center justify-center p-6">
            <form class="w-full max-w-lg rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5" novalidate
                  x-data="{ diterima: $wire.entangle('cashReceived'), total: {{ (int) $order->total }}, coba: false }"
                  x-on:submit.prevent="coba = true; if ((diterima ?? -1) >= total) $wire.payCash()">
                <p class="label">Bayar tunai &middot; {{ $order->code }}</p>
                <p class="text-4xl font-bold tracking-tight tabular-nums">{{ Money::rupiah($order->total) }}</p>
                <x-shop.keterangan-wajib />
                <div>
                    <x-shop.label for="ks-terima" :penanda="$this->penanda('cashReceived')">Uang diterima</x-shop.label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 text-3xl font-bold text-night-sky-300 pointer-events-none" aria-hidden="true">Rp</span>
                        <input id="ks-terima" type="text" inputmode="numeric" autocomplete="off" class="field !pl-16 text-3xl font-bold tabular-nums" placeholder="0" autofocus x-init="$nextTick(() => $el.focus())" data-kolom="cashReceived"
                               :value="angkaUang(diterima)" x-on:input="diterima = ketikUang($el)" x-on:keydown="lewatiTitik($event)"
                               @if ($this->wajib('cashReceived')) aria-required="true" @endif
                               :aria-invalid="coba && (diterima ?? -1) < total" aria-describedby="galat-cashReceived">
                    </div>
                    <p id="galat-cashReceived" class="mt-1.5 text-sm text-[#b42318]" x-show="coba && (diterima ?? -1) < total"
                       x-text="diterima === null ? 'Tulis uang yang diterima.' : 'Uang diterima kurang ' + $rupiah(total - diterima) + ' dari total.'" @unless ($errors->has('cashReceived')) style="display: none" @endunless>{{ $errors->first('cashReceived') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach (array_unique([(int) $order->total, (int) (ceil($order->total / 10000) * 10000), 20000, 50000, 100000]) as $nominal)
                        @if ($nominal >= $order->total)
                            <button type="button" x-on:click="diterima = {{ $nominal }}" class="rounded-full border-2 border-primary px-4 py-2 font-bold">{{ $nominal === (int) $order->total ? 'Uang pas' : Money::rupiah($nominal) }}</button>
                        @endif
                    @endforeach
                </div>
                <div class="flex items-baseline justify-between rounded-2xl bg-cream-200 px-4 py-3">
                    <span class="text-lg" x-text="(diterima ?? 0) >= total ? 'Kembalian' : 'Kurang'">Kembalian</span>
                    <span class="text-3xl font-bold tabular-nums" x-text="$rupiah(Math.abs((diterima ?? 0) - total))">{{ Money::rupiah($order->total) }}</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" wire:click="backToCart" class="button button-white w-full"><span class="relative z-[1]">Kembali</span></button>
                    <button type="submit" wire:loading.attr="disabled" wire:target="payCash" class="button button-primary w-full"><span class="relative z-[1]">Lunas</span></button>
                </div>
            </form>
        </main>

    {{-- QRIS --}}
    @elseif ($screen === 'qris' && $payment)
        <main class="flex-1 flex items-center justify-center p-6" wire:poll.2s="checkQris">
            <div class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5 text-center">
                <p class="label">Scan QRIS &middot; {{ $order?->code }}</p>
                <p class="text-4xl font-bold tracking-tight tabular-nums">{{ Money::rupiah($payment->amount) }}</p>
                <div class="mx-auto w-fit rounded-2xl border-2 border-cream-900 p-3 bg-white" wire:ignore>
                    @if ($payment->qr_string)
                        <canvas x-data x-init="window.gambarQr && window.gambarQr($el, @js($payment->qr_string))" class="block size-72" aria-label="Kode QRIS"></canvas>
                    @elseif ($payment->qr_url)
                        <img src="{{ $payment->qr_url }}" alt="Kode QRIS" class="block size-72">
                    @endif
                </div>
                @if ($payment->expires_at)
                    <p class="text-sm" x-data="{ sisa: {{ max(0, now()->diffInSeconds($payment->expires_at, false)) }} }" x-init="setInterval(() => sisa = Math.max(0, sisa - 1), 1000)">
                        Berlaku <span class="font-bold tabular-nums" x-text="Math.floor(sisa / 60) + ':' + String(Math.floor(sisa % 60)).padStart(2, '0')"></span> lagi. Layar pindah sendiri begitu pembayaran masuk.
                    </p>
                @endif
                <button type="button" wire:click="cancelQris" wire:confirm="Batalkan QRIS ini?" class="button button-white w-full"><span class="relative z-[1]">Batal, kembali ke keranjang</span></button>
            </div>
        </main>

    {{-- LUNAS --}}
    @elseif ($screen === 'lunas' && $order)
        <main class="flex-1 flex items-center justify-center p-6">
            <div class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5 text-center">
                <span class="mx-auto size-16 rounded-full bg-accent theme-border flex items-center justify-center"><x-ikon name="check" class="size-8" /></span>
                <h1 class="heading-sm">Lunas</h1>
                <p class="text-3xl font-bold tabular-nums">{{ Money::rupiah($order->total) }}</p>
                @if ($payment?->cash_received)
                    <p>Diterima {{ Money::rupiah($payment->cash_received) }} &middot; kembalian <strong>{{ Money::rupiah($payment->change_amount) }}</strong></p>
                @else
                    <p>Dibayar lewat {{ $payment?->channelLabel() ?? 'QRIS' }}</p>
                @endif
                <div class="grid grid-cols-2 gap-3">
                    <a href="{{ route('kasir.receipt', $order->code) }}" target="_blank" class="button button-white w-full"><span class="relative z-[1]">Cetak struk</span></a>
                    <button type="button" wire:click="newSale" class="button button-primary w-full"><span class="relative z-[1]">Transaksi baru</span></button>
                </div>
            </div>
        </main>

    {{-- TUTUP SHIFT --}}
    @elseif ($screen === 'tutup')
        <main class="flex-1 flex items-center justify-center p-6">
            @if ($closedSummary)
                <div class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-4">
                    <h1 class="heading-sm">Kasir ditutup</h1>
                    <dl class="space-y-2">
                        <div class="flex justify-between"><dt>Kas awal</dt><dd class="font-bold">{{ Money::rupiah($closedSummary['opening']) }}</dd></div>
                        <div class="flex justify-between"><dt>Penjualan tunai</dt><dd class="font-bold">{{ Money::rupiah($closedSummary['cash']) }}</dd></div>
                        <div class="flex justify-between"><dt>Penjualan QRIS</dt><dd class="font-bold">{{ Money::rupiah($closedSummary['qris']) }}</dd></div>
                        <div class="flex justify-between"><dt>Seharusnya di laci</dt><dd class="font-bold">{{ Money::rupiah($closedSummary['expected']) }}</dd></div>
                        <div class="flex justify-between"><dt>Dihitung</dt><dd class="font-bold">{{ Money::rupiah($closedSummary['counted']) }}</dd></div>
                        <div class="flex justify-between text-lg {{ $closedSummary['difference'] === 0 ? '' : 'text-[#b42318]' }}"><dt>Selisih</dt><dd class="font-bold">{{ Money::rupiah($closedSummary['difference']) }}</dd></div>
                        <div class="flex justify-between"><dt>Jumlah transaksi</dt><dd class="font-bold">{{ $closedSummary['orders'] }}</dd></div>
                    </dl>
                    <button type="button" wire:click="$set('closedSummary', null)" class="button button-primary w-full"><span class="relative z-[1]">Selesai</span></button>
                </div>
            @elseif ($shift)
                <form wire:submit="closeShift" class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5" novalidate
                      x-data="{ laci: $wire.entangle('countedCash') }">
                    <h1 class="heading-sm">Tutup kasir</h1>
                    <p class="text-sm">Hitung uang di laci, lalu tulis jumlahnya. Selisih dengan catatan sistem langsung terlihat sesudah disimpan.</p>
                    <x-shop.keterangan-wajib />
                    <div>
                        <x-shop.label for="ks-hitung" :penanda="$this->penanda('countedCash')">Uang di laci</x-shop.label>
                        <div class="relative">
                            <span class="absolute left-4 top-1/2 -translate-y-1/2 text-2xl font-bold text-night-sky-300 pointer-events-none" aria-hidden="true">Rp</span>
                            <input id="ks-hitung" type="text" inputmode="numeric" autocomplete="off" class="field !pl-14 text-2xl font-bold tabular-nums" placeholder="0" data-kolom="countedCash"
                                   :value="angkaUang(laci)" x-on:input="laci = ketikUang($el)" x-on:keydown="lewatiTitik($event)"
                                   @if ($this->wajib('countedCash')) aria-required="true" @endif @error('countedCash') aria-invalid="true" aria-describedby="galat-countedCash" @enderror>
                        </div>
                        @error('countedCash')<p id="galat-countedCash" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <x-shop.label for="ks-catatan" :penanda="$this->penanda('closeNotes')">Catatan</x-shop.label>
                        <textarea id="ks-catatan" rows="2" wire:model="closeNotes" maxlength="500" class="field" placeholder="Misalnya: uang Rp5.000 diambil untuk beli plastik"
                                  @error('closeNotes') aria-invalid="true" aria-describedby="galat-closeNotes" @enderror></textarea>
                        @error('closeNotes')<p id="galat-closeNotes" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" wire:click="backToCart" class="button button-white w-full"><span class="relative z-[1]">Batal</span></button>
                        <button type="submit" class="button button-primary w-full"><span class="relative z-[1]">Tutup kasir</span></button>
                    </div>
                </form>
            @endif
        </main>
    @else
        <main class="flex-1 flex items-center justify-center p-6">
            <button type="button" wire:click="newSale" class="button button-primary"><span class="relative z-[1]">Kembali ke kasir</span></button>
        </main>
    @endif
</div>
