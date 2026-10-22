@props(['url', 'judul', 'label' => 'Bagikan', 'konteks' => 'halaman ini', 'gelap' => false])
@php
    // Link share resmi tiap platform (tanpa script pihak ketiga): WhatsApp, Facebook, X, Telegram, lalu salin link dan
    // panel bagikan bawaan HP (Web Share API, hanya tampil kalau browser mendukung). Owner 22 Okt 2026: "yang button share,
    // kerjakan juga semua sampai tuntas" (Seobility: "few social sharing options")
    $tujuan = [
        ['whatsapp', 'WhatsApp', 'https://api.whatsapp.com/send?text='.rawurlencode($judul.' '.$url)],
        ['facebook', 'Facebook', 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($url)],
        ['x-twitter', 'X', 'https://twitter.com/intent/tweet?url='.rawurlencode($url).'&text='.rawurlencode($judul)],
        ['telegram', 'Telegram', 'https://t.me/share/url?url='.rawurlencode($url).'&text='.rawurlencode($judul)],
    ];
    // gelap: di atas footer ungu memakai kotak ikon yang sama dengan ikon akun sosial footer; terang: kotak putih bergaris
    $tombol = $gelap
        ? 'size-10 xl:size-9 rounded-full border-2 border-black xl:border-primary bg-accent text-primary interactive:bg-white transition-all duration-200'
        : 'size-11 rounded-full border-2 border-primary bg-white text-primary interactive:bg-accent transition-colors duration-200';
@endphp
{{-- salin(): salinTeks (app.js) melapor hasil sebenarnya; kalau clipboard tidak ada atau ditolak, kabarnya bilang cara
     manualnya (heuristic H9), bukan diam dan bukan "tersalin" palsu --}}
<div {{ $attributes->class('flex flex-wrap items-center gap-x-4 gap-y-3') }}
     x-data="{ kabar: '', bisaBagikan: typeof navigator !== 'undefined' && !! navigator.share,
               salin(url) {
                   salinTeks(url).then((ok) => {
                       this.kabar = ok ? 'Link tersalin' : 'Link belum tersalin. Salin dari kolom alamat browser.';
                       if (ok) setTimeout(() => this.kabar = '', 2500);
                   });
               } }">
    <p class="text-sm font-bold">{{ $label }}</p>
    <ul class="flex flex-wrap items-center gap-3" role="list">
        @foreach ($tujuan as [$ikon, $nama, $href])
            <li class="{{ $tombol }}">
                <a href="{{ $href }}" target="_blank" rel="noopener noreferrer nofollow" class="flex items-center justify-center size-full rounded-full"><x-ikon :name="$ikon" class="size-5" /><span class="sr-only">Bagikan {{ $konteks }} ke {{ $nama }}</span></a>
            </li>
        @endforeach
        <li class="{{ $tombol }}">
            <button type="button" class="flex items-center justify-center size-full rounded-full cursor-pointer"
                    x-on:click="salin(@js($url))">
                <x-ikon name="link" class="size-5" /><span class="sr-only">Salin link {{ $konteks }}</span>
            </button>
        </li>
        <li class="{{ $tombol }}" x-show="bisaBagikan" x-cloak>
            <button type="button" class="flex items-center justify-center size-full rounded-full cursor-pointer"
                    x-on:click="navigator.share({ title: @js($judul), url: @js($url) }).catch(() => {})">
                <x-ikon name="share" class="size-5" /><span class="sr-only">Bagikan {{ $konteks }} lewat aplikasi lain</span>
            </button>
        </li>
    </ul>
    {{-- live region selalu ada di DOM, isinya saja yang berganti: elemen yang muncul-hilang sering tidak diumumkan --}}
    <p class="text-sm font-medium" role="status" x-text="kabar"></p>
</div>
