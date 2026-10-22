{{-- Kartu gelap dua kolom (rujukan: "Meet your popcorn guru": alas primary, radius 20px, judul 56px, kutipan berwarna,
     isi 16px, gambar 3D di kanan). Isinya program reseller, fakta yang memang dijalankan toko. --}}
@if (\App\Support\Settings::get('reseller.enabled', true))
    <section class="py-12" aria-labelledby="judul-kartu-reseller">
        <div class="container">
            <div class="relative overflow-hidden rounded-[1.25rem] bg-primary text-white grid lg:grid-cols-2 gap-gutter items-center px-6 pt-12 pb-4 md:px-12 lg:px-[6.25rem] lg:py-16">
                <div class="relative z-10 space-y-5 max-w-xl">
                    <h2 id="judul-kartu-reseller" class="heading-lg">Mau jualan camilan kami?</h2>
                    <p class="body-xl text-accent">"Harga khusus reseller, dari kota mana pun."</p>
                    <div class="body-md"><p>{{ \App\Support\Settings::get('reseller.summary') }}</p></div>
                    <div class="pt-2">
                        <a href="{{ route('reseller') }}" class="button button-white">
                            <x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Daftar reseller</span><x-ikon name="sparkle" class="size-3" />
                        </a>
                    </div>
                </div>
                <div class="relative flex justify-center lg:justify-end" aria-hidden="true">
                    <div class="animate-drift w-56 md:w-72 xl:w-80" style="--animation-duration: 6000ms">
                        <img src="{{ \App\Support\Aset::url('img/desain/maskot-kantong-360.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/maskot-kantong.webp', [360], 700) }}"
                             sizes="(min-width: 1280px) 320px, (min-width: 768px) 288px, 224px" alt="Kantong camilan Teh Erma Snack berisi snack kondang" loading="lazy" width="700" height="714" class="block w-full h-auto rotate-[8deg] drop-shadow-[0_20px_30px_rgba(0,0,0,0.35)]">
                    </div>
                </div>
            </div>
        </div>
    </section>
@endif
