{{-- Layar kasir tablet. Satu komponen, beberapa layar: buka shift, jual, tunai, qris, lunas, tutup. --}}
@php
    use App\Support\Money;
    $shift = $this->shift;
    $quote = $this->quote;
    $order = $this->order;
    $payment = $this->payment;
    $allowNegative = (bool) \App\Support\Settings::get('stock.allow_negative', false);
@endphp
<div class="min-h-full flex flex-col">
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
            <form wire:submit="openShift" class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5">
                <h1 class="heading-sm">Buka kasir</h1>
                <div>
                    <label for="ks-lokasi" class="label">Lokasi stok</label>
                    <select id="ks-lokasi" wire:model="warehouseId" class="field">
                        @foreach ($warehouses as $w)
                            <option value="{{ $w->id }}">{{ $w->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="ks-awal" class="label">Uang di laci sekarang (kas awal)</label>
                    <input id="ks-awal" type="number" min="0" step="500" inputmode="numeric" wire:model="openingCash" class="field text-2xl font-bold">
                    @error('openingCash')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="button button-primary w-full"><span class="relative z-[1]">Mulai jualan</span></button>
            </form>
        </main>

    {{-- JUAL --}}
    @elseif ($screen === 'jual')
        <main class="flex-1 grid lg:grid-cols-[1fr_24rem] gap-4 p-4 lg:p-6 min-h-0">
            <section class="space-y-4 min-w-0" aria-label="Produk">
                <div class="flex flex-wrap gap-2 items-center">
                    <label for="ks-cari" class="sr-only">Cari produk</label>
                    <input id="ks-cari" type="search" wire:model.live.debounce.300ms="search" placeholder="Cari nama atau SKU" class="field !rounded-full !py-2.5 max-w-xs">
                    <button type="button" wire:click="$set('categoryId', null)" class="rounded-full px-4 py-2 text-sm font-bold border-2 {{ $categoryId ? 'border-cream-900 bg-white' : 'border-primary bg-accent' }}">Semua</button>
                    @foreach ($this->categories as $cat)
                        <button type="button" wire:click="$set('categoryId', {{ $cat->id }})" class="rounded-full px-4 py-2 text-sm font-bold border-2 {{ $categoryId === $cat->id ? 'border-primary bg-accent' : 'border-cream-900 bg-white' }}">{{ $cat->name }}</button>
                    @endforeach
                </div>
                <ul class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
                    @forelse ($this->products as $p)
                        @php
                            $stok = $this->stockMap[$p->id] ?? 0;
                            $habis = ! $allowNegative && $stok - ($cart[$p->id] ?? 0) <= 0;
                        @endphp
                        <li wire:key="p-{{ $p->id }}">
                            <button type="button" wire:click="add({{ $p->id }})" @disabled($habis)
                                    class="relative w-full text-left rounded-2xl bg-white border-2 border-cream-900 p-3 transition active:scale-[0.98] interactive:border-primary disabled:opacity-40 disabled:cursor-not-allowed">
                                <span class="block aspect-square rounded-xl bg-cream-500 overflow-hidden mb-2">
                                    @if ($p->image_url)<img src="{{ $p->image_url }}" alt="" class="size-full object-cover" loading="lazy">@endif
                                </span>
                                <span class="block font-bold leading-tight line-clamp-2">{{ $p->name }}</span>
                                <span class="flex items-center justify-between mt-1 text-sm">
                                    <span class="font-bold">{{ Money::rupiah($p->price) }}</span>
                                    <span class="{{ $stok <= 0 ? 'text-[#b42318]' : 'text-night-sky-300' }}">stok {{ $stok }}</span>
                                </span>
                                @if (($cart[$p->id] ?? 0) > 0)
                                    <span class="absolute top-2 right-2 min-w-7 h-7 px-2 rounded-full bg-primary text-white text-sm font-bold inline-flex items-center justify-center">{{ $cart[$p->id] }}</span>
                                @endif
                            </button>
                        </li>
                    @empty
                        <li class="col-span-full text-center py-12">Produk tidak ditemukan.</li>
                    @endforelse
                </ul>
            </section>

            <aside class="rounded-3xl bg-white theme-border flex flex-col min-h-[24rem] lg:max-h-[calc(100dvh-7rem)] lg:sticky lg:top-4" aria-label="Keranjang kasir">
                <div class="flex items-center justify-between px-5 pt-5 pb-3">
                    <h2 class="heading-2xs">Keranjang</h2>
                    @if ($cart !== [])
                        <button type="button" wire:click="clearCart" class="text-sm underline underline-offset-4">Kosongkan</button>
                    @endif
                </div>
                <ul class="flex-1 overflow-y-auto px-5 divide-y divide-cream-500">
                    @forelse ($quote->lines as $line)
                        <li class="py-3 flex items-center gap-3" wire:key="l-{{ $line->product->id }}">
                            <div class="flex-1 min-w-0">
                                <p class="font-bold leading-tight truncate">{{ $line->product->name }}</p>
                                <p class="text-sm text-night-sky-300">{{ Money::rupiah($line->unitPrice) }}</p>
                            </div>
                            <div class="inline-flex items-center rounded-full border-2 border-primary">
                                <button type="button" wire:click="decrement({{ $line->product->id }})" class="size-9 flex items-center justify-center" aria-label="Kurangi"><x-ikon name="minus" class="size-4" /></button>
                                <span class="min-w-7 text-center font-bold tabular-nums">{{ $line->qty }}</span>
                                <button type="button" wire:click="add({{ $line->product->id }})" class="size-9 flex items-center justify-center" aria-label="Tambah"><x-ikon name="plus" class="size-4" /></button>
                            </div>
                            <p class="w-20 text-right font-bold tabular-nums">{{ Money::rupiah($line->lineTotal) }}</p>
                        </li>
                    @empty
                        <li class="py-10 text-center text-night-sky-300">Ketuk produk untuk menambah.</li>
                    @endforelse
                </ul>
                <div class="border-t-2 border-cream-500 p-5 space-y-3">
                    <label for="ks-pembeli" class="sr-only">Nama pembeli</label>
                    <input id="ks-pembeli" type="text" wire:model="customerName" placeholder="Nama pembeli (opsional)" maxlength="100" class="field !py-2.5">
                    <div class="flex items-baseline justify-between">
                        <span class="text-lg">Total</span>
                        <span class="text-3xl font-bold tracking-tight tabular-nums">{{ Money::rupiah($quote->total) }}</span>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <button type="button" wire:click="checkout('tunai')" wire:loading.attr="disabled" @disabled($cart === []) class="button button-white w-full !px-3 !py-4"><span class="relative z-[1]">Tunai</span></button>
                        <button type="button" wire:click="checkout('qris')" wire:loading.attr="disabled" @disabled($cart === []) class="button button-primary w-full !px-3 !py-4"><x-ikon name="qr" class="size-5" /><span class="relative z-[1]">QRIS</span></button>
                    </div>
                </div>
            </aside>
        </main>

    {{-- TUNAI --}}
    @elseif ($screen === 'tunai' && $order)
        @php
            $kembali = max(0, (int) $cashReceived - (int) $order->total);
        @endphp
        <main class="flex-1 flex items-center justify-center p-6">
            <form wire:submit="payCash" class="w-full max-w-lg rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5">
                <p class="label">Bayar tunai &middot; {{ $order->code }}</p>
                <p class="text-4xl font-bold tracking-tight tabular-nums">{{ Money::rupiah($order->total) }}</p>
                <div>
                    <label for="ks-terima" class="label">Uang diterima</label>
                    <input id="ks-terima" type="number" min="0" step="500" inputmode="numeric" wire:model.live.debounce.250ms="cashReceived" class="field text-3xl font-bold" autofocus>
                </div>
                <div class="flex flex-wrap gap-2">
                    @foreach (array_unique([(int) $order->total, (int) (ceil($order->total / 10000) * 10000), 20000, 50000, 100000]) as $nominal)
                        @if ($nominal >= $order->total)
                            <button type="button" wire:click="$set('cashReceived', {{ $nominal }})" class="rounded-full border-2 border-primary px-4 py-2 font-bold">{{ $nominal === (int) $order->total ? 'Uang pas' : Money::rupiah($nominal) }}</button>
                        @endif
                    @endforeach
                </div>
                <div class="flex items-baseline justify-between rounded-2xl bg-cream-200 px-4 py-3">
                    <span class="text-lg">Kembalian</span>
                    <span class="text-3xl font-bold tabular-nums">{{ Money::rupiah($kembali) }}</span>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <button type="button" wire:click="backToCart" class="button button-white w-full"><span class="relative z-[1]">Kembali</span></button>
                    <button type="submit" wire:loading.attr="disabled" @disabled((int) $cashReceived < (int) $order->total) class="button button-primary w-full"><span class="relative z-[1]">Lunas</span></button>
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
                <form wire:submit="closeShift" class="w-full max-w-md rounded-3xl bg-white theme-border theme-drop-shadow-lg p-6 lg:p-8 space-y-5">
                    <h1 class="heading-sm">Tutup kasir</h1>
                    <p class="text-sm">Hitung uang di laci, lalu tulis jumlahnya. Selisih dengan catatan sistem langsung terlihat sesudah disimpan.</p>
                    <div>
                        <label for="ks-hitung" class="label">Uang di laci</label>
                        <input id="ks-hitung" type="number" min="0" step="500" inputmode="numeric" wire:model="countedCash" class="field text-2xl font-bold">
                        @error('countedCash')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label for="ks-catatan" class="label">Catatan (opsional)</label>
                        <textarea id="ks-catatan" rows="2" wire:model="closeNotes" class="field"></textarea>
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
