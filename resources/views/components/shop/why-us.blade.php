@props(['heading' => 'Belanja camilan tanpa ribet'])
@php
    // "Harga mulai Rp10.000" (harga termurah yang tayang); dulu "Semua Rp10.000" saat harga di database seragam, padahal
    // owner 22 Okt 2026: tidak semua camilan 10.000
    $harga = \App\Support\Seo::pricePhrase();
    $hargaLabel = $harga ? 'Harga '.$harga : 'Harga jelas di tiap produk';
    // alt untuk perayap; ikonnya aria-hidden karena labelnya tertulis tepat di bawah (pembaca layar tidak membaca dua kali)
    $alasan = [
        ['ikon-harga', $hargaLabel, 'Ikon label harga'],
        ['ikon-qris', 'Bayar QRIS, transfer, e-wallet', 'Ikon pembayaran QRIS'],
        ['ikon-kirim', 'Kirim ke seluruh Indonesia', 'Ikon paket dikirim'],
    ];
    if (\App\Support\Settings::get('shipping.pickup_enabled', true)) {
        $alasan[] = ['ikon-ambil', 'Bisa ambil sendiri di '.\App\Support\Seo::city(), 'Ikon ambil sendiri di toko'];
    }
@endphp
{{-- Baris ikon bulat (rujukan: "Clean snacks without compromise": judul 68px, empat lingkaran krem berisi ikon 3D, label di bawah) --}}
<section class="py-12 lg:pt-24 lg:pb-12" aria-labelledby="judul-alasan">
    <div class="container text-center space-y-10 lg:space-y-14">
        <h2 id="judul-alasan" class="heading-xl max-w-3xl mx-auto">{{ $heading }}</h2>
        <ul class="grid grid-cols-2 md:flex md:justify-center gap-x-4 gap-y-8 md:gap-x-6 lg:gap-x-10">
            @foreach ($alasan as [$ikon, $label, $altIkon])
                <li class="flex flex-col items-center gap-4 md:w-40 lg:w-44">
                    <span class="size-24 lg:size-26 rounded-full bg-cream-500 flex items-center justify-center p-4" aria-hidden="true">
                        <img src="{{ \App\Support\Aset::url('img/desain/'.$ikon.'.webp') }}" alt="{{ $altIkon }}" loading="lazy" class="max-h-full max-w-full object-contain">
                    </span>
                    <span class="body-lg font-medium leading-snug">{{ $label }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
