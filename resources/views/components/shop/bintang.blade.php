@props(['nilai', 'ukuran' => 'size-4'])
@php
    // bintang rating seperti rujukan (widget Okendo lesserevil, diukur 22 Okt 2026): lima bintang redup di belakang, bintang
    // berwarna di depannya terisi sesuai nilai, bintang terakhir SEBAGIAN (4,7 = empat penuh + 70 persen bintang kelima;
    // rujukan menulis lebar 94,6 persen). Dulu dibulatkan, jadi 4,7 tampil lima bintang penuh. Nama aksesibel memuat angka
    // persisnya, jadi warna bukan satu-satunya informasi.
    $nilai = max(0.0, min(5.0, (float) $nilai));
    $angka = rtrim(rtrim(number_format($nilai, 1, ',', '.'), '0'), ',');
@endphp
<span {{ $attributes->class('inline-flex items-center gap-0.5 text-primary') }} role="img" aria-label="Nilai {{ $angka }} dari 5">
    @for ($i = 1; $i <= 5; $i++)
        @php($isi = round(max(0, min(1, $nilai - ($i - 1))) * 100))
        <span class="relative inline-flex shrink-0">
            <x-ikon name="star" class="{{ $ukuran }} opacity-25" />
            @if ($isi > 0)
                <span class="absolute inset-y-0 left-0 overflow-hidden" style="width: {{ $isi }}%"><x-ikon name="star" class="{{ $ukuran }} max-w-none" /></span>
            @endif
        </span>
    @endfor
</span>
