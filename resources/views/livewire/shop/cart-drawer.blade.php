<div x-data="{ open: $wire.entangle('open') }"
     x-effect="document.documentElement.classList.toggle('overflow-hidden', open)"
     x-on:keydown.escape.window="open = false">
    <div class="fixed inset-0 z-[55] bg-primary/40" x-show="open" x-cloak x-transition.opacity.duration.200ms x-on:click="open = false" aria-hidden="true"></div>

    <aside class="fixed z-[56] top-0 right-0 h-dvh w-full max-w-[28rem] bg-cream-200 border-l-2 border-primary flex flex-col"
           x-show="open" x-cloak
           x-transition:enter="transition transform duration-300 ease-out" x-transition:enter-start="translate-x-full" x-transition:enter-end="translate-x-0"
           x-transition:leave="transition transform duration-200 ease-in" x-transition:leave-start="translate-x-0" x-transition:leave-end="translate-x-full"
           role="dialog" aria-modal="true" aria-labelledby="judul-keranjang" x-trap.noscroll="open">
        <div class="flex items-center justify-between gap-4 px-6 py-5 border-b-2 border-cream-500">
            <h2 id="judul-keranjang" class="heading-sm !text-2xl">Keranjang <span class="text-night-sky-300 font-medium">({{ $this->quote->itemCount }})</span></h2>
            <button type="button" class="size-12 rounded-full theme-border bg-accent flex items-center justify-center transition-colors interactive:bg-primary interactive:text-white" x-on:click="open = false" aria-label="Tutup keranjang">
                <x-ikon name="close" class="size-5" />
            </button>
        </div>

        @if ($notice)
            <div class="mx-6 mt-4 rounded-2xl bg-accent-200 px-4 py-3 text-sm font-medium" role="status">{{ $notice }}</div>
        @endif

        @if ($this->quote->isEmpty())
            <div class="flex-1 flex flex-col items-center justify-center text-center px-8 gap-5">
                <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" alt="" width="256" height="256" loading="lazy" class="size-24 rounded-full opacity-90">
                <div>
                    <p class="heading-xs">Keranjangmu masih kosong</p>
                    <p class="body-sm mt-2">Pilih camilan favoritmu dulu, nanti ongkirnya dihitung di checkout.</p>
                </div>
                <a href="{{ route('products.index') }}" class="button button-primary">
                    <x-ikon name="sparkle" class="size-3" /><span>Lihat camilan</span><x-ikon name="sparkle" class="size-3" />
                </a>
            </div>
        @else
            <ul class="flex-1 overflow-y-auto px-6 py-4 divide-y-2 divide-cream-500" role="list">
                @foreach ($this->quote->lines as $line)
                    @php
                        $p = $line->product;
                    @endphp
                    <li class="flex gap-4 py-4" wire:key="baris-{{ $p->id }}">
                        <a href="{{ route('products.show', $p) }}" class="shrink-0 size-20 rounded-2xl bg-cream-500 overflow-hidden">
                            @if ($p->image_url)
                                <img src="{{ $p->thumbUrl() }}" alt="" width="80" height="80" class="size-full object-cover" loading="lazy">
                            @endif
                        </a>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-start justify-between gap-3">
                                <a href="{{ route('products.show', $p) }}" class="font-bold leading-tight interactive:underline">{{ $p->name }}</a>
                                <span class="font-bold whitespace-nowrap">{{ \App\Support\Money::rupiah($line->lineTotal) }}</span>
                            </div>
                            <div class="text-sm text-night-sky-300 mt-1">{{ \App\Support\Money::rupiah($line->unitPrice) }} / bungkus</div>
                            <div class="mt-3 flex items-center justify-between gap-3">
                                <div class="inline-flex items-center rounded-full border-2 border-primary bg-white">
                                    <button type="button" class="size-9 flex items-center justify-center rounded-full interactive:bg-cream-500" wire:click="decrement({{ $p->id }})" aria-label="Kurangi {{ $p->name }}"><x-ikon name="minus" class="size-4" /></button>
                                    <span class="min-w-8 text-center font-bold tabular-nums" aria-live="polite">{{ $line->qty }}</span>
                                    <button type="button" class="size-9 flex items-center justify-center rounded-full interactive:bg-cream-500" wire:click="increment({{ $p->id }})" aria-label="Tambah {{ $p->name }}"><x-ikon name="plus" class="size-4" /></button>
                                </div>
                                <button type="button" class="text-sm underline underline-offset-4 interactive:no-underline" wire:click="remove({{ $p->id }})">Hapus</button>
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>

            <div class="border-t-2 border-cream-500 px-6 pt-5 pb-[calc(1.5rem+env(safe-area-inset-bottom))] space-y-4 bg-cream-100">
                <div class="flex items-center justify-between text-lg">
                    <span class="font-medium">Subtotal</span>
                    <span class="font-bold">{{ \App\Support\Money::rupiah($this->quote->subtotal) }}</span>
                </div>
                <p class="text-sm text-night-sky-300">Ongkir dihitung di halaman checkout sesuai alamat dan kurir yang kamu pilih.</p>
                <a href="{{ route('checkout') }}" class="button button-primary w-full">
                    <x-ikon name="sparkle" class="size-3" /><span>Checkout</span><x-ikon name="sparkle" class="size-3" />
                </a>
                <button type="button" class="block mx-auto text-sm font-medium underline underline-offset-4" x-on:click="open = false">Lanjut belanja</button>
            </div>
        @endif
    </aside>
</div>
