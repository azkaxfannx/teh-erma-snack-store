@props(['heading' => 'Dikirim lewat kurir pilihanmu', 'id' => 'judul-kurir'])
@php
    $courierNames = [
        'jne' => 'JNE', 'jnt' => 'J&T Express', 'sicepat' => 'SiCepat', 'pos' => 'POS Indonesia',
        'anteraja' => 'AnterAja', 'tiki' => 'TIKI', 'ninja' => 'Ninja Xpress', 'lion' => 'Lion Parcel', 'ide' => 'ID Express',
    ];
    // logo asli tiap kurir (App\Support\LogoKurir); kode tanpa berkas logo tetap tampil sebagai teks
    $couriers = collect((array) \App\Support\Settings::get('shipping.couriers', []))
        ->map(fn ($c) => ['nama' => $courierNames[$c] ?? strtoupper($c), 'logo' => \App\Support\LogoKurir::untuk((string) $c)])->values();
    $pickup = (bool) \App\Support\Settings::get('shipping.pickup_enabled', true);
@endphp
{{-- Strip kurir (rujukan: "Proudly Carried Nationwide"; logo ritel mereka diganti logo kurir yang memang tersedia di
     checkout). Kelas kotak logo disalin dari pita rujukan (alat/rujukan/bedah-pita-logo.mjs, 16 Okt 2026) --}}
<section class="pt-12 pb-12 overflow-x-hidden" aria-labelledby="{{ $id }}">
    <div class="space-y-4 md:space-y-6 xl:space-y-9">
        <div class="container flex flex-row justify-center items-center gap-4">
            <x-ikon name="sparkle" class="size-[13px] text-accent" />
            <h2 id="{{ $id }}" class="heading-xs lg:heading-2xs relative">{{ $heading }}</h2>
            <x-ikon name="sparkle" class="size-[13px] text-accent" />
        </div>
        <div class="md:container">
            <div class="md:rounded-3xl whitespace-nowrap overflow-hidden flex flex-nowrap bg-accent py-7 md:py-10 marquee-track-30">
                @foreach ([0, 1] as $salinan)
                    <div class="flex justify-start items-center w-fit shrink-0" @if ($salinan) aria-hidden="true" @endif>
                        @foreach ($couriers as $kurir)
                            @if ($kurir['logo'])
                                {{-- salinan kedua (pita berjalan) tetap ber-alt untuk perayap; pembaca layar melewatinya lewat aria-hidden di pembungkusnya --}}
                                <img src="{{ $kurir['logo']['url'] }}" alt="{{ $kurir['nama'] }}" width="{{ $kurir['logo']['w'] }}" height="{{ $kurir['logo']['h'] }}"
                                     class="w-auto px-6 md:px-9 max-w-35 h-13.5 md:max-w-[194px] md:h-[72px] object-contain" loading="lazy" decoding="async">
                            @else
                                <span class="px-6 md:px-9 text-2xl md:text-[2rem] font-extrabold tracking-tight text-primary leading-[3.375rem] md:leading-[4.5rem]">{{ $kurir['nama'] }}</span>
                            @endif
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        @if ($pickup)
            <div class="flex justify-center items-center gap-4">
                <div class="relative">
                    <div class="size-8 absolute right-full mr-3 top-0 -mt-1 p-0.5 text-primary"><x-ikon name="map-pin" class="size-7" /></div>
                    <a class="button-text-large" href="{{ route('contact') }}">
                        <span class="relative z-[1]">Ambil sendiri di Cilacap</span>
                        <x-wave-underline :width="190" />
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>
