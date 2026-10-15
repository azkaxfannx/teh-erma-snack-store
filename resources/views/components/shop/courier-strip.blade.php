@props(['heading' => 'Dikirim lewat kurir pilihanmu', 'id' => 'judul-kurir'])
@php
    $courierNames = [
        'jne' => 'JNE', 'jnt' => 'J&T Express', 'sicepat' => 'SiCepat', 'pos' => 'POS Indonesia',
        'anteraja' => 'AnterAja', 'tiki' => 'TIKI', 'ninja' => 'Ninja Xpress', 'lion' => 'Lion Parcel', 'ide' => 'ID Express',
    ];
    $couriers = collect((array) \App\Support\Settings::get('shipping.couriers', []))
        ->map(fn ($c) => $courierNames[$c] ?? strtoupper($c))->values();
    $pickup = (bool) \App\Support\Settings::get('shipping.pickup_enabled', true);
@endphp
{{-- Strip kurir (rujukan: "Proudly Carried Nationwide"; logo ritel mereka diganti nama kurir yang memang tersedia di checkout) --}}
<section class="pt-12 pb-12 overflow-x-hidden" aria-labelledby="{{ $id }}">
    <div class="space-y-4 md:space-y-6 xl:space-y-9">
        <div class="container flex flex-row justify-center items-center gap-4">
            <x-icon name="sparkle" class="size-[13px] text-accent" />
            <h2 id="{{ $id }}" class="heading-xs lg:heading-2xs relative">{{ $heading }}</h2>
            <x-icon name="sparkle" class="size-[13px] text-accent" />
        </div>
        <div class="md:container">
            <div class="md:rounded-3xl whitespace-nowrap overflow-hidden flex flex-nowrap bg-accent py-7 md:py-10 marquee-track-30">
                @foreach ([0, 1] as $salinan)
                    <div class="flex justify-start items-center w-fit shrink-0" @if ($salinan) aria-hidden="true" @endif>
                        @foreach ($couriers as $nama)
                            <span class="px-6 md:px-9 text-2xl md:text-[2rem] font-extrabold tracking-tight text-primary leading-[3.375rem] md:leading-[4.5rem]">{{ $nama }}</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        </div>
        @if ($pickup)
            <div class="flex justify-center items-center gap-4">
                <div class="relative">
                    <div class="size-8 absolute right-full mr-3 top-0 -mt-1 p-0.5 text-primary"><x-icon name="map-pin" class="size-7" /></div>
                    <a class="button-text-large" href="{{ route('contact') }}">
                        <span class="relative z-[1]">Ambil sendiri di Cilacap</span>
                        <x-wave-underline :width="190" />
                    </a>
                </div>
            </div>
        @endif
    </div>
</section>
