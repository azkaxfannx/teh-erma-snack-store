{{-- Halaman keranjang (cadangan tanpa laci, juga tujuan saat checkout dibuka dengan keranjang kosong).
     Ubah jumlah lewat laci keranjang yang sama; halaman dimuat ulang sesudah isi keranjang berubah. --}}
<x-layouts.shop title="Keranjang" :noindex="true">
    <x-shop.breadcrumb :items="[['Keranjang', null]]" />

    <section class="container pb-16 lg:pb-24" x-data x-on:cart-count.window="window.location.reload()">
        <h1 class="heading-xl text-center pb-10 lg:pb-14">Keranjang</h1>

        @if ($quote->isEmpty())
            <div class="max-w-lg mx-auto text-center space-y-5 py-8">
                <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" alt="" width="256" height="256" class="size-24 rounded-full mx-auto">
                <p class="heading-xs">Keranjangmu masih kosong</p>
                <p class="body-md">Pilih camilan dulu, nanti ongkirnya dihitung di checkout.</p>
                <a href="{{ route('products.index') }}" class="button button-primary"><x-ikon name="sparkle" class="size-3" /><span>Lihat camilan</span><x-ikon name="sparkle" class="size-3" /></a>
            </div>
        @else
            <div class="grid lg:grid-cols-12 gap-gutter">
                <div class="lg:col-span-7 xl:col-span-8">
                    <ul class="divide-y-2 divide-cream-500 border-y-2 border-cream-500">
                        @foreach ($quote->lines as $line)
                            @php
                                $p = $line->product;
                            @endphp
                            <li class="flex gap-4 py-5">
                                <a href="{{ route('products.show', $p) }}" class="shrink-0 size-24 rounded-2xl bg-cream-500 overflow-hidden">
                                    @if ($p->image_url)<img src="{{ $p->thumbUrl() }}" alt="" width="96" height="96" class="size-full object-cover" loading="lazy">@endif
                                </a>
                                <div class="flex-1 min-w-0 flex flex-col justify-center gap-1">
                                    <a href="{{ route('products.show', $p) }}" class="heading-2xs interactive:underline">{{ $p->name }}</a>
                                    <p class="text-sm text-night-sky-300">{{ $line->qty }} x {{ \App\Support\Money::rupiah($line->unitPrice) }}</p>
                                </div>
                                <p class="font-bold self-center whitespace-nowrap">{{ \App\Support\Money::rupiah($line->lineTotal) }}</p>
                            </li>
                        @endforeach
                    </ul>
                    <button type="button" class="mt-5 text-sm font-medium underline underline-offset-4 interactive:no-underline" x-on:click="Livewire.dispatch('cart-open')">Ubah jumlah atau hapus barang</button>
                </div>
                <aside class="lg:col-span-5 xl:col-span-4">
                    <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-4 lg:sticky lg:top-8">
                        <div class="flex justify-between text-lg"><span>Subtotal ({{ $quote->itemCount }} bungkus)</span><span class="font-bold">{{ \App\Support\Money::rupiah($quote->subtotal) }}</span></div>
                        <p class="text-sm">Ongkir dihitung di checkout sesuai alamat dan kurir yang kamu pilih.</p>
                        <a href="{{ route('checkout') }}" class="button button-primary w-full"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Checkout</span><x-ikon name="sparkle" class="size-3" /></a>
                        <a href="{{ route('products.index') }}" class="block text-center text-sm font-medium underline underline-offset-4">Lanjut belanja</a>
                    </div>
                </aside>
            </div>
        @endif
    </section>
</x-layouts.shop>
