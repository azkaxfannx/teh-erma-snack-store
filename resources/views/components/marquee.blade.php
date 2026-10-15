@props(['items' => null])
@php
    // Pita berjalan (rujukan: marquee LesserEvil, 20 detik per putaran, tiga salinan, garis atas-bawah 2px).
    // Isinya fakta toko sendiri, ikon digambar sendiri.
    $items ??= [
        ['ikon' => 'mangkuk', 'teks' => 'enak & renyah'],
        ['ikon' => 'truk', 'teks' => 'dikirim ke seluruh indonesia'],
        ['ikon' => 'qr', 'teks' => 'bayar qris, transfer bank, e-wallet'],
        ['ikon' => 'bintang', 'teks' => 'terima reseller'],
    ];
    $ikon = [
        'mangkuk' => '<svg viewBox="0 0 40 30" width="40" height="30"><path d="M3 13h34c0 8-7.6 14-17 14S3 21 3 13z" fill="#FFB55C" stroke="#602A78" stroke-width="2"/><path d="M8 13c1-4 4-6 7-5 1-4 6-5 8-2 3-2 7 0 7 4 2 0 4 1 4 3" fill="#F0B323" stroke="#602A78" stroke-width="2" stroke-linejoin="round"/></svg>',
        'truk' => '<svg viewBox="0 0 44 30" width="44" height="30"><rect x="2" y="5" width="24" height="17" rx="3" fill="#C98BDB" stroke="#602A78" stroke-width="2"/><path d="M26 10h8l6 7v5H26z" fill="#FFB55C" stroke="#602A78" stroke-width="2" stroke-linejoin="round"/><circle cx="11" cy="24" r="4" fill="#fff" stroke="#602A78" stroke-width="2"/><circle cx="33" cy="24" r="4" fill="#fff" stroke="#602A78" stroke-width="2"/></svg>',
        'qr' => '<svg viewBox="0 0 30 30" width="30" height="30"><rect x="2" y="2" width="26" height="26" rx="6" fill="#fff" stroke="#602A78" stroke-width="2"/><path d="M7 7h6v6H7zM17 7h6v6h-6zM7 17h6v6H7zM17 17h3v3h-3zM21 21h2v2h-2z" fill="#602A78"/></svg>',
        'bintang' => '<svg viewBox="0 0 26 26" width="26" height="26"><path d="M13 1c1.2 7.2 4.8 10.8 12 12-7.2 1.2-10.8 4.8-12 12C11.8 17.8 8.2 14.2 1 13c7.2-1.2 10.8-4.8 12-12z" fill="#FFB55C" stroke="#602A78" stroke-width="2" stroke-linejoin="round"/></svg>',
    ];
@endphp
<div {{ $attributes->merge(['class' => 'overflow-x-hidden py-4 border-y-2 border-primary']) }} role="region" aria-label="Keunggulan">
    <div class="marquee-track whitespace-nowrap flex flex-nowrap *:pr-6 md:*:pr-9">
        @foreach ([0, 1, 2] as $salinan)
            <div class="space-x-6 md:space-x-9 *:inline-block *:align-middle" @if ($salinan > 0) aria-hidden="true" @endif>
                @foreach ($items as $item)
                    <div class="w-8 md:w-13.5 [&>svg]:mx-auto [&>svg]:w-[65%] md:[&>svg]:w-auto [&>svg]:h-auto">{!! $ikon[$item['ikon']] ?? $ikon['bintang'] !!}</div>
                    <div class="text-primary font-normal text-sm md:text-xl lowercase">{{ $item['teks'] }}</div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
