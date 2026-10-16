{{-- Arti bintang, sekali di atas form yang punya kolom wajib. aria-hidden: pembaca layar sudah mendengar "wajib" dari
     aria-required di tiap kolom, jadi kalimat tentang bintang hanya untuk mata. --}}
<p {{ $attributes->class('text-sm') }} aria-hidden="true">Kolom bertanda <span class="tanda-wajib !ml-0">*</span> wajib diisi.</p>
