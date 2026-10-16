@props(['heading' => 'Belanja camilan tanpa ribet'])
@php
    $prices = \App\Models\Product::query()->where('is_active', true)->distinct()->pluck('price');
    $hargaLabel = $prices->count() === 1
        ? 'Semua '.\App\Support\Money::rupiah((int) $prices->first())
        : 'Harga jelas di tiap produk';
    $alasan = [
        ['ikon-harga', $hargaLabel],
        ['ikon-qris', 'Bayar QRIS, transfer, e-wallet'],
        ['ikon-kirim', 'Kirim ke seluruh Indonesia'],
    ];
    if (\App\Support\Settings::get('shipping.pickup_enabled', true)) {
        $alasan[] = ['ikon-ambil', 'Bisa ambil sendiri di '.\App\Support\Seo::city()];
    }
@endphp
{{-- Baris ikon bulat (rujukan: "Clean snacks without compromise": judul 68px, empat lingkaran krem berisi ikon 3D, label di bawah) --}}
<section class="py-12 lg:pt-24 lg:pb-12" aria-labelledby="judul-alasan">
    <div class="container text-center space-y-10 lg:space-y-14">
        <h2 id="judul-alasan" class="heading-xl max-w-3xl mx-auto">{{ $heading }}</h2>
        <ul class="grid grid-cols-2 md:flex md:justify-center gap-x-4 gap-y-8 md:gap-x-6 lg:gap-x-10">
            @foreach ($alasan as [$ikon, $label])
                <li class="flex flex-col items-center gap-4 md:w-40 lg:w-44">
                    <span class="size-24 lg:size-26 rounded-full bg-cream-500 flex items-center justify-center p-4">
                        <img src="{{ \App\Support\Aset::url('img/desain/'.$ikon.'.webp') }}" alt="" loading="lazy" class="max-h-full max-w-full object-contain">
                    </span>
                    <span class="body-lg font-medium leading-snug">{{ $label }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
