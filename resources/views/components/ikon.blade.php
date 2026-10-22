@props(['name', 'class' => 'size-5'])
@php
    // Ikon garis sederhana yang digambar sendiri (bukan salinan aset rujukan). fill/stroke ikut currentColor.
    $paths = [
        'sparkle' => ['fill', 'M6.5 0c.6 3.6 2.9 5.9 6.5 6.5-3.6.6-5.9 2.9-6.5 6.5C5.9 9.4 3.6 7.1 0 6.5 3.6 5.9 5.9 3.6 6.5 0z', '0 0 13 13'],
        // panah carousel: proporsi panah rujukan (kotak 22x20, batang hampir selebar kotak, kepala siku 90 derajat, ujung
        // tajam), digambar ulang sebagai garis 1.9 unit. Versi lama (0 0 24 24, ujung bulat) tampil 16 px lawan 25 px rujukan
        'arrow-right' => ['siku', 'M.27 9.83H20.43M11.88 1.28l8.55 8.55-8.55 8.55', '0 0 22 20'],
        'arrow-left' => ['siku', 'M21.73 9.83H1.57M10.12 1.28 1.57 9.83l8.55 8.55', '0 0 22 20'],
        'arrow-up' => ['stroke', 'M12 20V5m-6 6 6-6 6 6', '0 0 24 24'],
        'chevron-down' => ['stroke', 'm6 9 6 6 6-6', '0 0 24 24'],
        'chevron-right' => ['stroke', 'm9 6 6 6-6 6', '0 0 24 24'],
        'chevron-left' => ['stroke', 'm15 6-6 6 6 6', '0 0 24 24'],
        'bag' => ['stroke', 'M6 8h12l-1 12H7L6 8zm3 0V6a3 3 0 0 1 6 0v2', '0 0 24 24'],
        'menu' => ['stroke', 'M3 6h18M3 12h18M3 18h18', '0 0 24 24'],
        'close' => ['stroke', 'M6 6l12 12M18 6 6 18', '0 0 24 24'],
        'plus' => ['stroke', 'M12 5v14M5 12h14', '0 0 24 24'],
        'minus' => ['stroke', 'M5 12h14', '0 0 24 24'],
        'check' => ['stroke', 'm5 12 4 4 10-10', '0 0 24 24'],
        'search' => ['stroke', 'm20 20-4.5-4.5M17 10.5a6.5 6.5 0 1 1-13 0 6.5 6.5 0 0 1 13 0z', '0 0 24 24'],
        'trash' => ['stroke', 'M5 7h14M10 11v6m4-6v6M6 7l1 13h10l1-13M9 7V4h6v3', '0 0 24 24'],
        'truck' => ['stroke', 'M3 6h11v10H3zM14 9h4l3 4v3h-7M7 19a2 2 0 1 0 0-4 2 2 0 0 0 0 4zm10 0a2 2 0 1 0 0-4 2 2 0 0 0 0 4z', '0 0 24 24'],
        'qr' => ['stroke', 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 14h2v2M14 18h2M18 18h2v2h-2', '0 0 24 24'],
        'store' => ['stroke', 'M4 9l2-5h12l2 5M4 9h16v11H4zM9 20v-6h6v6M4 9c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3s3-1.3 3-3c0 1.7 1.3 3 3 3', '0 0 24 24'],
        'map-pin' => ['stroke', 'M12 21s-7-6.2-7-11.5a7 7 0 1 1 14 0C19 14.8 12 21 12 21zm0-9a2.5 2.5 0 1 0 0-5 2.5 2.5 0 0 0 0 5z', '0 0 24 24'],
        'mail' => ['stroke', 'M4 6h16v12H4zM4 7l8 6 8-6', '0 0 24 24'],
        'clock' => ['stroke', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zm0-13v5l3 2', '0 0 24 24'],
        'tag' => ['stroke', 'M3 12V4h8l9 9-8 8-9-9zm5-4.5h.01', '0 0 24 24'],
        'users' => ['stroke', 'M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm-6 10a6 6 0 0 1 12 0M16 3.5a4 4 0 0 1 0 7.5M21 21a6 6 0 0 0-4-5.7', '0 0 24 24'],
        'receipt' => ['stroke', 'M6 3h12v18l-3-2-3 2-3-2-3 2V3zm3 5h6m-6 4h6m-6 4h4', '0 0 24 24'],
        'info' => ['stroke', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18zm0-10v6m0-9.5h.01', '0 0 24 24'],
        'copy' => ['stroke', 'M9 9h11v11H9zM5 15H4V4h11v1', '0 0 24 24'],
        'external' => ['stroke', 'M14 4h6v6m0-6-9 9M18 14v6H4V6h6', '0 0 24 24'],
        'whatsapp' => ['fill', 'M12 2a10 10 0 0 0-8.6 15.1L2 22l5-1.3A10 10 0 1 0 12 2zm0 18.2a8.2 8.2 0 0 1-4.2-1.2l-.3-.2-3 .8.8-2.9-.2-.3A8.2 8.2 0 1 1 12 20.2zm4.5-6.1c-.2-.1-1.5-.7-1.7-.8-.2-.1-.4-.1-.6.1l-.8 1c-.1.2-.3.2-.5.1a6.7 6.7 0 0 1-3.3-2.9c-.3-.4.2-.4.7-1.4.1-.2 0-.3 0-.4l-.8-1.8c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.4.1-.6.3-.2.2-.8.8-.8 1.9s.8 2.2.9 2.4c.1.1 1.6 2.4 3.9 3.4 1.4.6 2 .7 2.7.6.4-.1 1.5-.6 1.7-1.2.2-.6.2-1.1.1-1.2l-.6-.3z', '0 0 24 24'],
        'instagram' => ['stroke', 'M7 3h10a4 4 0 0 1 4 4v10a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V7a4 4 0 0 1 4-4zm5 13a4 4 0 1 0 0-8 4 4 0 0 0 0 8zm5.5-9.5h.01', '0 0 24 24'],
        'tiktok' => ['fill', 'M16.6 3c.4 2.2 1.7 3.6 3.9 3.8v3.1a7 7 0 0 1-3.9-1.2v6.1A5.8 5.8 0 1 1 10.8 9v3.2a2.7 2.7 0 1 0 2.6 2.7V3h3.2z', '0 0 24 24'],
        'facebook' => ['fill', 'M14 8.5V6.7c0-.8.5-1 1-1h2.2V2.2L14.3 2C11.2 2 10.5 4.3 10.5 5.8v2.7H8.3V12h2.2v10H14V12h2.9l.4-3.5H14z', '0 0 24 24'],
        'shopee' => ['stroke', 'M5 8h14l-1 12H6L5 8zm4 0a3 3 0 0 1 6 0M10 15.5c.4.6 1.2 1 2 1 1.1 0 2-.6 2-1.5 0-2-4-1.2-4-3 0-.8.8-1.5 1.9-1.5.7 0 1.4.3 1.8.8', '0 0 24 24'],
        // bintang rating ulasan (22 Okt 2026). Tampilan nilai: bintang kosong = warna redup seperti rujukan (shop.bintang).
        // Pilihan nilai di form: bintang belum dipilih = garis (fill-transparent + stroke), kontras kontrol WCAG 1.4.11
        'star' => ['fill', 'M12 2.6l2.9 5.9 6.5.95-4.7 4.6 1.1 6.45L12 17.45l-5.8 3.05 1.1-6.45-4.7-4.6 6.5-.95L12 2.6z', '0 0 24 24'],
        // tombol bagikan (22 Okt 2026)
        'x-twitter' => ['fill', 'M17.8 3h3.1l-6.8 7.8L22 21h-6.2l-4.9-6.4L5.3 21H2.2l7.3-8.3L2 3h6.4l4.4 5.8L17.8 3zm-1.1 16.2h1.7L7.4 4.7H5.6l11.1 14.5z', '0 0 24 24'],
        'telegram' => ['fill', 'M21.9 4.3 18.7 19.4c-.2 1-.9 1.3-1.7.8l-4.8-3.5-2.3 2.2c-.3.3-.5.5-1 .5l.3-4.9 9-8.1c.4-.3-.1-.5-.6-.2L6.5 13 1.7 11.5c-1-.3-1-1 .2-1.5l18.6-7.2c.9-.3 1.6.2 1.4 1.5z', '0 0 24 24'],
        'share' => ['stroke', 'M8.6 13.5l6.8 4M15.4 6.5l-6.8 4M18 8a3 3 0 1 0 0-6 3 3 0 0 0 0 6zM6 15a3 3 0 1 0 0-6 3 3 0 0 0 0 6zm12 7a3 3 0 1 0 0-6 3 3 0 0 0 0 6z', '0 0 24 24'],
        'link' => ['stroke', 'M10 14a4 4 0 0 0 5.66 0l3-3a4 4 0 0 0-5.66-5.66l-1 1M14 10a4 4 0 0 0-5.66 0l-3 3a4 4 0 0 0 5.66 5.66l1-1', '0 0 24 24'],
    ];
    [$mode, $d, $vb] = $paths[$name] ?? $paths['info'];
@endphp
<svg {{ $attributes->merge(['class' => $class]) }} viewBox="{{ $vb }}" aria-hidden="true" focusable="false"
    @if ($mode === 'fill') fill="currentColor" @elseif ($mode === 'siku') fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="butt" stroke-linejoin="miter" @else fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" @endif>
    <path d="{{ $d }}" />
</svg>
