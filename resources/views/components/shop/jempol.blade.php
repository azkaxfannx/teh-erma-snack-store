@props(['redup' => false])
{{-- Ilustrasi jempol untuk tabel banding beranda, gaya ikon "How we snack up" rujukan (jempol berisi warna, lengan baju beda
     warna, garis tebal, tiga garis kilau; kotak 50x54 px, tangan dan lengan sekitar 49x41 px seperti rujukan). Digambar sendiri
     dari bentuk ikon Lucide thumbs-up (lisensi ISC) yang direntang ke kotak 50x54 (x 2,48, y 2,05), bukan salinan aset
     rujukan. Versi redup (kolom kedua) tanpa kilau dan berisi krem, seperti kolom pembanding rujukan. --}}
<svg {{ $attributes->merge(['class' => 'w-12.5 h-13.5']) }} viewBox="-1.2 -1 52.4 56.2" aria-hidden="true" focusable="false"
     fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
    <path d="M.5 33.5a4.96 4.1 0 0 1 4.96-4.1h7.44V54H5.46a4.96 4.1 0 0 1-4.96-4.1z" fill="{{ $redup ? 'var(--color-cream-500)' : 'var(--color-bright-orange)' }}" />
    <path d="M12.9 54h26.04a4.96 4.1 0 0 0 4.76-2.95l5.78-16.4A4.96 4.1 0 0 0 44.72 29.4H30.26l2.48-8.45A7.76 6.42 0 0 0 25.3 13l-8.56 14.12A4.96 4.1 0 0 1 12.3 29.4h.6z" fill="{{ $redup ? 'var(--color-cream-500)' : 'var(--color-accent)' }}" />
    @unless ($redup)
        <path d="M27.5 6.5V1.5M23 8 20 5m12 3 3-3" />
    @endunless
</svg>
