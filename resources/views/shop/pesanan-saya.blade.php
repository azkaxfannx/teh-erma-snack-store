{{--
    Pesanan saya: pesanan yang pernah dibuat atau dibuka di perangkat ini (App\Support\PesananSaya, cookie terenkripsi),
    tanpa akun. Tujuan tab Pesanan app belanja Android. Isi kartu dari daftar layar app (stitch/PROMPTS-APP.md A9): status
    berkata-kata (bukan warna saja), nomor pesanan, tanggal, jumlah camilan, foto, total, satu aksi utama.
--}}
@php
    use App\Enums\OrderStatus;
    use App\Support\Money;
    $chip = fn (OrderStatus $s): array => match ($s) {
        OrderStatus::PendingPayment => ['bg-accent-200 text-primary-900', 'clock'],
        OrderStatus::Paid => ['bg-primary-soft text-primary', 'check'],
        OrderStatus::Processing => ['bg-primary-soft text-primary', 'store'],
        OrderStatus::Shipped => ['bg-primary-soft text-primary', 'truck'],
        OrderStatus::Completed => ['bg-cream-500 text-primary', 'check'],
        default => ['bg-[#fef3f2] text-[#b42318]', 'close'],
    };
    [$labelTab, $tampil] = $grup[$tab];
@endphp
<x-layouts.shop title="Pesanan saya" description="Daftar pesanan Teh Erma Snack yang dibuat di perangkat ini." :noindex="true">
    <x-shop.breadcrumb :items="[['Pesanan saya', null]]" />

    <section class="container pb-16 lg:pb-24">
        <div class="max-w-2xl mx-auto space-y-8">
            <div class="text-center space-y-4">
                <h1 class="heading-xl">Pesanan saya</h1>
                <p class="body-lg">Pesanan yang kamu buat atau buka di perangkat ini.</p>
            </div>

            @if (session('pesanan_saya'))
                <p class="rounded-2xl bg-accent-200 px-5 py-3 font-medium" role="status">{{ session('pesanan_saya') }}</p>
            @endif

            @if ($total === 0)
                <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 text-center space-y-5">
                    <p class="heading-xs">Belum ada pesanan di perangkat ini</p>
                    <p class="body-md">Pesanan yang kamu buat di sini muncul otomatis. Pesan lewat HP atau browser lain? Cari pakai nomor pesanan dan nomor WhatsApp.</p>
                    {{-- tombol utama TERAKHIR: paling kanan saat sebaris, paling bawah saat bertumpuk di HP; urutan DOM =
                         urutan tampil, tanpa flex-col-reverse (heuristic STANDAR Y) --}}
                    <div class="flex flex-col sm:flex-row sm:justify-center gap-3">
                        <a href="{{ route('order.lookup') }}" class="button button-white">Cek pesanan</a>
                        <a href="{{ route('products.index') }}" class="button button-primary"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Lihat camilan</span><x-ikon name="sparkle" class="size-3" /></a>
                    </div>
                </div>
            @else
                {{-- tab berupa link biasa (tanpa JS): bisa dibuka ulang, dibagikan, dan dipakai tombol back --}}
                <nav aria-label="Saring pesanan">
                    <ul class="grid grid-cols-3 gap-2" role="list">
                        @foreach ($grup as $kunci => [$label, $daftar])
                            <li>
                                <a href="{{ route('orders.mine', ['tab' => $kunci]) }}"
                                   @if ($kunci === $tab) aria-current="page" @endif
                                   class="flex min-h-12 items-center justify-center gap-1.5 rounded-full border-2 border-primary px-3 text-sm font-bold transition-colors {{ $kunci === $tab ? 'bg-primary text-white' : 'bg-white text-primary interactive:bg-primary-soft' }}">
                                    {{ $label }}<span class="tabular-nums font-medium">({{ $daftar->count() }})</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </nav>

                @if ($tampil->isEmpty())
                    <p class="rounded-3xl bg-cream-500 p-6 text-center body-md">Tidak ada pesanan {{ strtolower($labelTab) }} saat ini.</p>
                @else
                    <ul class="space-y-4" role="list">
                        @foreach ($tampil as $order)
                            @php
                                [$kelasChip, $ikonChip] = $chip($order->status);
                                $foto = $order->items->map(fn ($i) => $i->product?->image_url)->filter()->unique()->values();
                                $jumlah = (int) $order->items->sum('qty');
                                $aksi = match ($order->status) {
                                    OrderStatus::PendingPayment => 'Bayar sekarang',
                                    OrderStatus::Shipped => 'Lacak pesanan',
                                    default => 'Lihat detail',
                                };
                            @endphp
                            <li class="rounded-3xl bg-white theme-border p-5 lg:p-6">
                                {{-- urutan isi A9: chip di barisnya sendiri, nomor pesanan, lalu keterangan. Dulu tanggal di kanan chip,
                                     dan di 390 chip "Menunggu bayar" yang lebar mendorongnya turun baris: posisi tanggal beda antar kartu --}}
                                <span class="inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-sm font-bold {{ $kelasChip }}">
                                    <x-ikon :name="$ikonChip" class="size-4" />{{ $order->status->getLabel() }}
                                </span>
                                <p class="mt-3 text-lg font-bold tabular-nums tracking-wide">{{ $order->code }}</p>
                                <p class="text-sm">{{ $order->created_at->translatedFormat('d M Y, H.i') }} WIB &middot; {{ $jumlah }} bungkus{{ $order->fulfillment === \App\Enums\Fulfillment::Pickup ? ', ambil sendiri' : '' }}</p>

                                @if ($foto->isNotEmpty())
                                    <div class="mt-4 flex items-center gap-2" aria-hidden="true">
                                        @foreach ($foto->take(4) as $src)
                                            <span class="size-12 shrink-0 overflow-hidden rounded-xl bg-cream-500"><img src="{{ $src }}" alt="" class="size-full object-cover" loading="lazy" width="48" height="48"></span>
                                        @endforeach
                                        @if ($foto->count() > 4)
                                            <span class="text-sm font-bold">+{{ $foto->count() - 4 }}</span>
                                        @endif
                                    </div>
                                @endif

                                <div class="mt-5 flex flex-wrap items-end justify-between gap-3 border-t-2 border-cream-500 pt-4">
                                    <p>
                                        <span class="block text-xs font-bold uppercase tracking-[0.06em]">Total</span>
                                        <span class="text-xl font-bold tabular-nums">{{ Money::rupiah($order->total) }}</span>
                                    </p>
                                    <a href="{{ $order->statusUrl() }}" class="button {{ $order->status === OrderStatus::PendingPayment ? 'button-primary' : 'button-white' }} button-sm">
                                        <span class="relative z-[1]">{{ $aksi }}</span><span class="sr-only"> {{ $order->code }}</span>
                                    </a>
                                </div>

                                {{-- membuang dari daftar perangkat ini saja (HP bersama, pesanan lama); pesanannya tidak tersentuh --}}
                                <form method="post" action="{{ route('orders.mine.forget') }}" class="mt-3"
                                      onsubmit="return confirm('Hapus {{ $order->code }} dari daftar di perangkat ini? Pesanannya sendiri tidak berubah dan tetap bisa dicari lewat Cek pesanan.')">
                                    @csrf
                                    <input type="hidden" name="code" value="{{ $order->code }}">
                                    <input type="hidden" name="tab" value="{{ $tab }}">
                                    <button type="submit" class="inline-flex min-h-6 items-center gap-1 text-sm underline underline-offset-2">
                                        <x-ikon name="trash" class="size-4" />Hapus dari daftar<span class="sr-only"> {{ $order->code }}</span>
                                    </button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif

                <p class="text-center body-sm">Daftar ini tersimpan di perangkat ini saja. Pesanan dari HP lain? <a href="{{ route('order.lookup') }}" class="font-bold underline">Cek pesanan</a> pakai nomor pesanan dan nomor WhatsApp.</p>
            @endif
        </div>
    </section>
</x-layouts.shop>
