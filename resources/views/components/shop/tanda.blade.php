@props(['penanda'])
{{-- Penanda kolom (heuristic STANDAR U). Nilainya WAJIB diputuskan pemanggil dari aturan validasi (App\Support\Penanda),
     tanpa nilai bawaan: form baru yang lupa memutuskan langsung error, bukan diam-diam tampil tanpa tanda.
     Jarak ke label memakai margin, bukan spasi: output komponen Blade di-trim, jadi spasi di depan span hilang di halaman
     biasa ("EMAIL(opsional)", terlihat di screenshot audit reseller 390, 16 Okt 2026). --}}
@if ($penanda === \App\Support\Penanda::WAJIB)<span {{ $attributes->class('tanda-wajib') }} aria-hidden="true">*</span>@elseif ($penanda === \App\Support\Penanda::OPSIONAL)<span {{ $attributes->class('ml-[0.35em] normal-case font-medium tracking-normal') }}>(opsional)</span>@elseif ($penanda !== \App\Support\Penanda::BAWAAN)@php throw new \InvalidArgumentException('penanda harus wajib, opsional, atau bawaan, bukan '.var_export($penanda, true)); @endphp @endif
