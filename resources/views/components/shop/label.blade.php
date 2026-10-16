@props(['for', 'penanda'])
{{-- Label kolom form plus penandanya. "for" dan "penanda" wajib diisi pemanggil (lihat komponen shop.tanda). --}}
<label for="{{ $for }}" {{ $attributes->class('label') }}>{{ $slot }}<x-shop.tanda :penanda="$penanda" /></label>
