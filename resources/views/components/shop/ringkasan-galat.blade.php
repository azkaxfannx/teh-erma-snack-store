@props(['kolom', 'galat'])
{{-- Ringkasan error di dekat tombol kirim (heuristic STANDAR F): semua kolom yang salah sekaligus, tiap nama membawa ke
     kolomnya, dan ringkasan menggulir dirinya masuk layar (tombol kirim sering di dasar form panjang).
     $kolom: [field => [label, id elemen]]; $galat: MessageBag. Error di luar $kolom (mis. cari tujuan) tidak dihitung. --}}
@php($salah = collect($galat->keys())->filter(fn ($k) => isset($kolom[$k]))->unique()->values())
@if ($salah->isNotEmpty())
    <div {{ $attributes->class('rounded-2xl border-2 border-[#b42318] bg-white px-4 py-3 text-sm text-[#b42318]') }} role="alert" x-data x-init="$el.scrollIntoView({ block: 'nearest' })">
        <p class="font-bold">Periksa lagi {{ $salah->count() }} kolom:</p>
        {{-- link inline py-1: area tekan 26 px (WCAG 2.5.8); jarak antarbaris 6 px supaya area tekan dua link tidak bertumpuk --}}
        <ul class="mt-1 list-disc pl-5 space-y-1.5">
            @foreach ($salah as $k)
                <li><a href="#{{ $kolom[$k][1] }}" class="py-1 underline underline-offset-2" x-on:click.prevent="document.getElementById(@js($kolom[$k][1]))?.focus()">{{ $kolom[$k][0] }}</a></li>
            @endforeach
        </ul>
    </div>
@endif
