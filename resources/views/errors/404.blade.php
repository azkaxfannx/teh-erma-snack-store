<x-layouts.shop title="Halaman tidak ditemukan" :noindex="true">
    <section class="container py-20 lg:py-28 text-center">
        <div class="max-w-xl mx-auto space-y-6">
            <img src="{{ \App\Support\Aset::url('img/desain/potongan-kondang-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-kondang.webp', [200], 400) }}" sizes="112px"
                 width="400" height="413" alt="" class="w-28 mx-auto animate-drift" style="--animation-duration: 4000ms">
            <h1 class="heading-xl">Halamannya nggak ketemu</h1>
            <p class="body-lg">Mungkin link-nya salah ketik atau produknya sudah tidak dijual. Coba cari dari daftar camilan, ya.</p>
            <div class="flex flex-wrap justify-center gap-4 pt-2">
                <a href="{{ route('products.index') }}" class="button button-primary"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Lihat camilan</span><x-ikon name="sparkle" class="size-3" /></a>
                <a href="{{ route('home') }}" class="button button-white"><span class="relative z-[1]">Ke beranda</span></a>
            </div>
        </div>
    </section>
</x-layouts.shop>
