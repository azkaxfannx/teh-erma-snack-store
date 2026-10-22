{{--
    Beranda. Urutan, ukuran, jarak, dan perilaku tiap section mengikuti beranda lesserevil.com (bedah 16 Okt 2026,
    docs/desain-rujukan.md). Isi diganti fakta toko sendiri; bukti sosial milik rujukan (logo jaringan ritel,
    klaim organik) tidak disalin, bentuk section-nya diisi hal yang benar tentang toko ini.
--}}
@php
    $allowNegative = (bool) \App\Support\Settings::get('stock.allow_negative', false);
@endphp
<x-layouts.shop :description="\App\Support\Seo::homeDescription()">

    {{-- 1. HERO: foto penuh, teks rata kiri di bawah (desktop) dan tengah (HP), satu tombol --}}
    <section class="relative bg-primary text-white" aria-label="Sorotan">
        {{-- tinggi persis rumus hero rujukan (CSS variable LesserEvil, dibaca 16 Okt 2026): di bawah 1024 px = tinggi foto HP
             mereka (rasio 1261/767 = 164.41vw) dijepit 600 px sampai 100vh - 144 px; mulai 1024 px = min(57vw, 100vh - 144 px).
             Rumus lama (100svh - 203 px) cuma cocok di 390 dan 1440: 697 lawan 756 px di 768, 756 lawan 584 px di 1024
             (alat/rujukan/bedah-section.mjs). min-h, bukan h: teks yang lebih tinggi tetap memanjangkan hero, tidak meluber --}}
        <div class="relative grid-stack justify-items-end min-h-[max(600px,min(164.41vw,calc(100vh-144px)))] lg:min-h-[min(57vw,calc(100vh-144px))]">
            {{-- foto dan lapisan gelap absolut: tinggi hero ditentukan rumus layar, bukan tinggi asli foto --}}
            <picture class="absolute inset-0 block">
                <source media="(min-width: 64rem)" srcset="{{ \App\Support\Aset::url('img/desain/hero-desktop-1600.webp') }} 1600w, {{ \App\Support\Aset::url('img/desain/hero-desktop.webp') }} 2736w" sizes="100vw">
                {{-- HP (gambar LCP): varian 720 untuk 360 px DPR 2, 800 untuk 412 px DPR 1,75 (butuh 721 px: tanpa varian 800
                     browser loncat ke 1080, 257 KB lawan 152 KB; Lighthouse 16 Okt 2026 malam), 1080 untuk DPR 2,5 ke atas --}}
                <img src="{{ \App\Support\Aset::url('img/desain/hero-mobile-720.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/hero-mobile.webp', [720, 800], 1080) }}" sizes="100vw"
                     alt="Kantong camilan Teh Erma Snack berisi kerupuk seblak dan keripik ubi ungu, melayang di latar oranye"
                     width="1080" height="1924" fetchpriority="high"
                     class="size-full object-cover object-center lg:object-[80%_50%]">
            </picture>
            {{-- lapisan gelap setinggi hero, gradasi halus tanpa tepi: menjaga kontras teks putih di atas latar oranye --}}
            <div class="absolute inset-0 pointer-events-none bg-linear-to-t from-black/55 via-black/15 via-45% to-transparent lg:bg-linear-to-r lg:from-black/45 lg:via-black/15 lg:via-40% lg:to-transparent lg:to-60%" aria-hidden="true"></div>
            <div class="relative z-10 w-full self-end">
                <div class="px-gutter lg:container grid gap-gutter md:grid-cols-6 lg:grid-cols-12 items-end">
                    <div class="rte md:col-span-full lg:col-span-6 xl:col-span-5 pb-9 py-gutter lg:px-0 text-center lg:text-left space-y-4 lg:space-y-5 md:max-w-3xl md:mx-auto lg:max-w-none lg:mx-0">
                        <h1 class="heading-md uppercase">{{ \App\Support\Settings::get('home.hero_title') }}</h1>
                        <div class="body-md lg:body-xl">
                            <p>{{ \App\Support\Settings::get('home.hero_subtitle') }}</p>
                        </div>
                        <div class="pt-2 lg:pt-4 flex gap-4 lg:gap-6 flex-wrap flex-col lg:flex-row items-center lg:justify-start">
                            <a href="{{ route('products.index') }}" class="button button-primary">
                                <x-ikon name="sparkle" class="size-3" /><span>{{ \App\Support\Settings::get('home.hero_cta') }}</span><x-ikon name="sparkle" class="size-3" />
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 2. Pita berjalan --}}
    <x-marquee />

    {{-- 3. Carousel produk dengan kolom judul (rujukan: "Healthier-for-you snacks you'll love") --}}
    <section class="pt-8 pb-12 md:pt-12 md:pb-12 overflow-x-hidden" aria-labelledby="judul-favorit">
        <div class="container relative z-10 grid grid-cols-1 gap-y-9 lg:gap-gutter lg:grid-cols-12">
            {{-- kolom judul SETINGGI baris (tanpa self-center) dan isinya ditengahkan lewat align-content, persis kelas rujukan:
                 penutup krem di belakangnya harus menutup kartu yang sudah lewat ke kiri SELURUHNYA. Dengan self-center kolom
                 hanya setinggi teks (351 px lawan kartu 683 px) dan kotak judul terlihat mengambang menimpa tengah kartu
                 pertama sesudah panah next diklik (alat/rujukan/bedah-carousel-kolom.mjs, 16 Okt 2026) --}}
            <div class="rte relative z-10 text-center flex flex-col items-center justify-center lg:text-left lg:block lg:items-center lg:content-center lg:col-span-4">
                <div class="hidden lg:block -z-[1] absolute inset-y-0 -right-gutter mr-2 w-screen bg-cream-200 pointer-events-none" role="presentation"></div>
                <h2 id="judul-favorit" class="heading-md relative">Camilan yang bikin nagih</h2>
                <div class="body-lg relative">
                    {{-- "renyahnya bikin nambah" = kata H1 hero (Seobility 22 Okt 2026: kata H1 wajib muncul juga di isi halaman) --}}
                    <p>Keripik, kerupuk, dan aneka snack gurih yang renyahnya bikin nambah, buat teman ngeteh, bekal, atau stok jualan. Pilih, masukkan keranjang, kami kirim.</p>
                </div>
                <div class="pt-2 lg:pt-4 flex gap-4 lg:gap-6 flex-wrap flex-col lg:flex-row items-start">
                    <a href="{{ route('products.index') }}" class="button button-primary">
                        <x-ikon name="sparkle" class="size-3" /><span>Lihat semua camilan</span><x-ikon name="sparkle" class="size-3" />
                    </a>
                </div>
            </div>
            <div class="lg:col-span-8 z-0">
                <div class="splide -mx-2 pb-4" data-carousel="produk" aria-label="Daftar camilan">
                    <div class="splide__track !overflow-visible mb-5 lg:mb-0">
                        {{-- div, bukan ul/li: Splide memberi tiap slide role="group" yang tidak sah untuk li (axe aria-allowed-role) --}}
                        <div class="splide__list">
                            @foreach ($products as $product)
                                <div class="splide__slide flex">
                                    <div class="px-2 flex flex-col w-full">
                                        <div class="relative bg-cream-500 rounded-3xl group p-4 lg:p-6 border-2 border-transparent overflow-hidden transition interactive:theme-border interactive:theme-drop-shadow-lg interactive:bg-white flex-1 w-full flex flex-col">
                                            {{-- link sekartu dengan teks sr-only, bukan aria-label: perayap membaca anchor text dari isi link
                                                 (Seobility 22 Okt 2026: 11 link tanpa anchor text) --}}
                                            <a class="absolute inset-0 z-20 rounded-3xl" href="{{ route('products.show', $product) }}"><span class="sr-only">{{ $product->name }}</span></a>
                                            <figure>
                                                <div class="aspect-[1/1.25] rounded-2xl relative -m-4 p-4 lg:-m-6 lg:p-6 xl:-m-8 xl:p-8">
                                                    <span class="block w-full absolute top-0 inset-x-0 p-24 aspect-square" aria-hidden="true">
                                                        <span class="rounded-full block size-full bg-accent blur-[4rem] opacity-0 group-interactive:opacity-100 transition-opacity duration-300"></span>
                                                    </span>
                                                    @if ($product->image_url)
                                                        @php $srcsetProduk = $product->imageSrcset(); @endphp
                                                        <img src="{{ $product->thumbUrl() }}" @if ($srcsetProduk) srcset="{{ $srcsetProduk }}" sizes="(min-width: 1024px) 30vw, (min-width: 640px) 45vw, 80vw" @endif
                                                             alt="{{ $product->name }}" width="1200" height="1200" loading="lazy"
                                                             class="block size-full object-contain object-center relative z-10 rounded-2xl mix-blend-multiply">
                                                    @endif
                                                </div>
                                            </figure>
                                            <div class="flex justify-between gap-4 pt-4 xl:pt-5 xl:gap-6 mt-auto">
                                                <div class="flex flex-col gap-1 xl:gap-2.5">
                                                    <h3 class="heading-xs font-bold">{{ $product->name }}</h3>
                                                    @if ($product->tagline)
                                                        <p class="body-sm xl:body-md">{{ $product->tagline }}</p>
                                                    @endif
                                                    <p class="body-md font-bold">{{ \App\Support\Money::rupiah($product->price) }}</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div class="splide__arrows mx-2 flex px-half-gutter justify-between static lg:-mt-6 lg:absolute lg:top-1/2 lg:h-0 lg:inset-x-0">
                        <button type="button" class="splide__arrow splide__arrow--prev relative z-30 transition-all flex justify-center items-center size-12 rounded-full theme-border bg-accent disabled:bg-transparent interactive:not-disabled:bg-primary interactive:not-disabled:text-white cursor-pointer" aria-label="Sebelumnya">
                            <x-ikon name="arrow-left" class="w-[21px] h-[18px] lg:w-[25px] lg:h-[21px]" />
                        </button>
                        <button type="button" class="splide__arrow splide__arrow--next relative z-30 transition-all flex justify-center items-center size-12 rounded-full theme-border bg-accent disabled:bg-transparent interactive:not-disabled:bg-primary interactive:not-disabled:text-white cursor-pointer" aria-label="Berikutnya">
                            <x-ikon name="arrow-right" class="w-[21px] h-[18px] lg:w-[25px] lg:h-[21px]" />
                        </button>
                    </div>
                    {{-- ruang ul.splide__pagination rujukan (16 px, sesudah panah seperti urutan DOM mereka). Titik rujukan 0x0 px:
                         tidak terlihat tapi tetap bisa di-focus keyboard, cacat aksesibilitas yang tidak disalin; cukup ruangnya.
                         Tanpa ruang ini kolom judul dan penutupnya 16 px lebih pendek (alat/rujukan/bedah-section.mjs, 16 Okt 2026) --}}
                    <div class="h-4" aria-hidden="true"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 4. Strip kurir --}}
    <x-shop.courier-strip />

    {{-- 5. Pill kategori dengan potongan camilan melayang (rujukan: "Curb your cravings by giving in to them") --}}
    {{-- padding per breakpoint = CSS variable section rujukan: HP 4.5/8.5rem, tablet 5/5rem, desktop 2/6rem (nilai desktop
         dulu terlewat, jadi di 1024 ke atas 80/80 px lawan 32/96 px) --}}
    <section class="overflow-hidden relative pt-18 pb-34 md:pt-20 md:pb-20 lg:pt-8 lg:pb-24" aria-labelledby="judul-kategori">
        <div class="md:container px-gutter relative">
            <div class="relative grid grid-cols-6 gap-gutter xl:gap-y-10 lg:grid-cols-12 py-8">
                <div class="col-span-6 lg:col-start-3 lg:col-span-8 text-center space-y-6">
                    <h2 id="judul-kategori" class="heading-2xl relative">Ngemil apa hari ini? Pilih sesukamu</h2>
                    <div class="hidden md:block md:mt-8 lg:mt-12 xl:mt-17.5">
                        <div class="body-lg relative"><p>Jelajahi kategori</p></div>
                    </div>
                </div>
                <div class="col-span-6 lg:col-start-3 lg:col-span-8 xl:col-start-4 xl:col-span-6">
                    {{-- tanpa pt: kelas rujukan rte:pt-2 lg:rte:pt-4 hanya berlaku di dalam .rte, dan grup pill ini di luar .rte
                         (rujukan terukur padding 0; salinan lama pt-2 lg:pt-4 menambah 16 px) --}}
                    <div class="flex gap-4 lg:gap-6 flex-wrap flex-row justify-center">
                        @foreach ($categories as $i => $category)
                            @php
                                $warna = \App\Support\CategoryColor::for($category->slug, $i);
                            @endphp
                            <a href="{{ route('categories.show', $category) }}" class="button button-primary-solid button-warna-rasa" style="background-color: {{ $warna['hex'] }}">
                                <x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">{{ $category->name }}</span><x-ikon name="sparkle" class="size-3" />
                            </a>
                        @endforeach
                        <a href="{{ route('products.index') }}" class="button button-primary-solid button-warna-rasa" style="background-color: #3bbfad">
                            <x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Semua camilan</span><x-ikon name="sparkle" class="size-3" />
                        </a>
                    </div>
                </div>
                <div class="bg-white rounded-[100%] size-full absolute -z-[1] blur-[150px]" aria-hidden="true"></div>
            </div>
            {{-- tujuh aset melayang: posisi, ukuran, rotasi, dan durasi sama dengan rujukan mulai md. Di HP dua aset atas naik
                 ke padding atas section: judul Indonesia 3 baris, jadi di posisi rujukan (top 3-5%) keduanya duduk di
                 bawah baris pertama judul (rujukan di 390 menaruhnya di ATAS judul; audit 16 Okt 2026) --}}
            <div class="pointer-events-none animate-drift absolute -z-[1] flex left-[5%] -top-16 max-w-[65px] lg:top-[10%] min-[1380px]:max-w-[135px] min-[1380px]:max-h-[135px]" style="--animation-duration: 3000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto -rotate-15" src="{{ \App\Support\Aset::url('img/desain/potongan-tahu-bulat-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-tahu-bulat.webp', [200], 400) }}" sizes="(min-width: 1380px) 135px, 65px" width="400" height="396" alt="Sebutir tahu bulat" loading="lazy">
            </div>
            <div class="pointer-events-none animate-drift absolute -z-[1] flex right-[7%] -top-14 max-w-[70px] lg:top-[10%]" style="--animation-duration: 7000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-keciput-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-keciput.webp', [200], 400) }}" sizes="70px" width="400" height="402" alt="Sebutir keciput wijen" loading="lazy">
            </div>
            <div class="pointer-events-none animate-drift absolute -z-[1] flex -left-6 bottom-[35%] max-w-[75px]" style="--animation-duration: 11000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-ketempling-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-ketempling.webp', [200], 400) }}" sizes="75px" width="400" height="399" alt="Sekeping ketempling" loading="lazy">
            </div>
            <div class="pointer-events-none animate-drift absolute -z-[1] hidden md:flex right-[5%] top-[40%] max-w-[95px] max-h-[95px] min-[1380px]:max-w-[125px] min-[1380px]:max-h-[125px] min-[1380px]:right-[2%] min-[1380px]:top-[45%]" style="--animation-duration: 6000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto -rotate-35" src="{{ \App\Support\Aset::url('img/desain/potongan-kerupuk-kulit-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-kerupuk-kulit.webp', [200], 400) }}" sizes="(min-width: 1380px) 125px, 95px" width="400" height="423" alt="Sekeping kerupuk kulit" loading="lazy">
            </div>
            <div class="pointer-events-none animate-drift absolute -z-[1] hidden min-[1380px]:flex left-[7%] top-[45%] max-w-[65px]" style="--animation-duration: 5000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-kondang-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-kondang.webp', [200], 400) }}" sizes="65px" width="400" height="413" alt="Sebutir snack kondang" loading="lazy">
            </div>
            <div class="pointer-events-none animate-drift absolute -z-[1] hidden md:flex left-[12%] bottom-12 max-w-[55px]" style="--animation-duration: 7000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-potato-stik-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-potato-stik.webp', [200], 400) }}" sizes="55px" width="400" height="361" alt="Sebatang potato stik" loading="lazy">
            </div>
            {{-- di HP turun ke padding bawah section (pb-34, selalu kosong): di posisi rujukan ia menimpa pill terakhir di
                 320-330 dan 530-650, dan baris pill ikut berubah tiap owner menambah kategori (audit 16 Okt 2026) --}}
            <div class="pointer-events-none animate-drift absolute -z-[1] flex right-[12%] -bottom-20 md:bottom-12 max-w-[65px]" style="--animation-duration: 5000ms" aria-hidden="true">
                <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-tahu-bulat-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-tahu-bulat.webp', [200], 400) }}" sizes="65px" width="400" height="396" alt="Sebutir tahu bulat" loading="lazy">
            </div>
        </div>
    </section>

    {{-- 6. Kartu misi bergradasi (rujukan: "Snack clean, live bold.") --}}
    <section class="py-12" aria-label="Tentang Teh Erma">
        <div class="md:container relative px-0 md:px-6 lg:px-[36px]">
            <div class="relative md:rounded-3xl overflow-hidden w-full xl:w-10/12 mx-auto" style="background: linear-gradient(90deg, rgba(255, 163, 0, 1), rgba(201, 139, 219, 1) 100%);">
                {{-- pb-32 di HP: maskot yang menyeberang ke section berikut berhenti di ruang kosong ini, bukan di atas baris
                     terakhir paragraf (paragraf Indonesia lebih panjang dari rujukan; audit 16 Okt 2026) --}}
                <div class="rte flex flex-col text-center items-center mx-auto pt-12 pb-32 md:pb-12 px-6 md:px-0 gap-y-7 md:max-w-[75%] relative z-10">
                    {{-- dibungkus div blok seperti div.shopify-block rujukan: line box 24 px, bukan 18 px span langsung di flex --}}
                    <div><span class="inline-block tag-sm">Camilan gurih dari Cilacap</span></div>
                    <div class="body-2xl relative">
                        <p>Kami ingin camilan enak gampang didapat: dikemas rapi dalam kantong zip yang bisa ditutup lagi, bisa dipesan dari HP, dan dikirim ke mana pun di Indonesia.</p>
                    </div>
                    <x-wave-underline :width="157" />
                </div>
            </div>
            {{-- ukuran dan posisi rujukan mulai 1572 (container mentok di 98.25rem). Di bawahnya kartu menyempit sementara
                 paragraf kita jauh lebih panjang dari rujukan, jadi maskot diperkecil: 300 px di 1280-1571 (368 px menimpa baris
                 pertama di 1284-1564), 224 px dan bergeser 16 px di lg (menimpa huruf "K" di 1024), 176 px di HP sampai md
                 (menimpa judul section berikut di 768). Sweep tiap 10 px: alat/uji/cek-hiasan-lebar.mjs (16 Okt 2026) --}}
            <div class="pointer-events-none animate-drift absolute top-full -mt-24 md:-mt-28 -left-12 lg:-left-16 xl:-left-12 lg:top-1/2 lg:-mt-24 xl:-mt-40 min-[1572px]:-mt-49 w-44 h-46 lg:w-56 lg:h-58.5 xl:w-75 xl:h-80 min-[1572px]:w-92 min-[1572px]:h-98 z-20" aria-hidden="true">
                <div class="rotate-[-13.45deg] aspect-[92/98] relative">
                    <img class="object-contain block w-full h-auto relative z-10" src="{{ \App\Support\Aset::url('img/desain/maskot-kantong-360.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/maskot-kantong.webp', [360], 700) }}" sizes="(min-width: 1572px) 368px, (min-width: 1280px) 300px, (min-width: 1024px) 224px, 176px" width="700" height="714" alt="Kantong camilan Teh Erma Snack berisi snack kondang" loading="lazy">
                    <div class="absolute inset-0 bg-radial from-cream-500/70 from-20% to-60% to-cream-500/0 rotate-10"></div>
                </div>
            </div>
        </div>
    </section>

    {{-- 7. Carousel kategori berfoto (rujukan: "Snacks that satisfy") --}}
    @php
        // alt = isi foto kartu yang sebenarnya (dilihat 22 Okt 2026), untuk perayap; pembaca layar membaca nama kategorinya
        $altKartu = [
            'keripik' => 'Kantong keripik ubi ungu, ketempling, dan keripik pangpang Teh Erma Snack',
            'kerupuk' => 'Kantong kerupuk seblak mix dan kerupuk kulit Teh Erma Snack',
            'aneka' => 'Kantong potato stik, coco crunch, tahu bulat, dan snack kondang Teh Erma Snack',
        ];
        $kartuKategori = $categories->map(function ($c) use ($altKartu) {
            $foto = match ($c->slug) { 'keripik' => 'keripik', 'kerupuk' => 'kerupuk', default => 'aneka' };

            return ['nama' => $c->name, 'url' => route('categories.show', $c), 'gambar' => 'img/desain/kartu-'.$foto.'.webp', 'alt' => $altKartu[$foto]];
        })->push(['nama' => 'Semua camilan', 'url' => route('products.index'), 'gambar' => 'img/desain/kartu-semua.webp', 'alt' => 'Aneka camilan Teh Erma Snack dalam kantong zip']);
    @endphp
    <section class="w-full overflow-hidden" aria-labelledby="judul-pilih">
        <div class="relative container py-14 space-y-8">
            <div class="relative z-10">
                <div class="space-y-4 md:space-y-0 flex flex-col items-center justify-center text-center md:text-left md:flex-row md:justify-between md:items-center">
                    <h2 id="judul-pilih" class="heading-md relative">Pilih kesukaanmu</h2>
                    <a class="button-text-large" href="{{ route('products.index') }}">
                        {{-- sr-only pembeda dari tombol "Lihat semua camilan" di section produk (anchor text kembar) --}}
                        <span class="relative z-[1]">Lihat semua camilan<span class="sr-only"> di katalog</span></span>
                        <x-wave-underline :width="159" />
                    </a>
                </div>
            </div>
            <div class="splide -mx-3 lg:-mx-4.5 pb-7.5 md:pb-11.5" data-carousel="kategori" aria-label="Kategori camilan">
                <div class="splide__arrows mx-2 flex px-half-gutter justify-between absolute top-full inset-x-0">
                    <button type="button" class="splide__arrow splide__arrow--prev transition-all flex justify-center items-center size-12 rounded-full theme-border bg-accent disabled:bg-transparent interactive:not-disabled:bg-primary interactive:not-disabled:text-white cursor-pointer" aria-label="Sebelumnya">
                        <x-ikon name="arrow-left" class="w-[21px] h-[18px] lg:w-[25px] lg:h-[21px]" />
                    </button>
                    <button type="button" class="splide__arrow splide__arrow--next transition-all flex justify-center items-center size-12 rounded-full theme-border bg-accent disabled:bg-transparent interactive:not-disabled:bg-primary interactive:not-disabled:text-white cursor-pointer" aria-label="Berikutnya">
                        <x-ikon name="arrow-right" class="w-[21px] h-[18px] lg:w-[25px] lg:h-[21px]" />
                    </button>
                </div>
                <div class="splide__track !overflow-visible">
                    <div class="splide__list">
                        @foreach ($kartuKategori as $kartu)
                            <div class="splide__slide px-3 lg:px-4.5">
                                <a href="{{ $kartu['url'] }}" class="block relative group theme-drop-shadow-lg rounded-3xl aspect-[1/1.288]">
                                    <div class="absolute overflow-hidden inset-0 rounded-3xl theme-border bg-cream-500">
                                        {{-- kartu tampil 1/2/3 per layar; sizes = lebar TERUKUR (16 dan 22 Okt 2026): HP 100vw - 84px
                                             (328 px di 412), tablet 50vw - 62px, desktop 33vw - 70px (268 px di 1024, 407 di 1440).
                                             Dulu 85vw/45vw/30vw: di 412 DPR 1,75 butuh 613 px, 13 px di atas varian 600, jadi
                                             browser mengunduh file 1000 px (4 kartu 933 KB, Lighthouse: 635 KB terbuang) --}}
                                        <img src="{{ \App\Support\Aset::url(str_replace('.webp', '-600.webp', $kartu['gambar'])) }}" srcset="{{ \App\Support\Aset::srcset($kartu['gambar'], [600], 1000) }}"
                                             sizes="(min-width: 1024px) calc(33vw - 70px), (min-width: 640px) calc(50vw - 62px), calc(100vw - 84px)" width="1000" height="1333" alt="{{ $kartu['alt'] }}" aria-hidden="true" loading="lazy"
                                             class="size-full object-cover object-center transition-transform duration-250 group-interactive:scale-115 group-interactive:rotate-4 rounded-2xl">
                                    </div>
                                    <span class="absolute bottom-0 inset-x-0 p-5 lg:p-8 text-center z-10 block">
                                        <span class="bg-white text-primary group-interactive:bg-primary group-interactive:text-white transition-colors rounded-full leading-none py-3 px-4 sm:py-4 sm:px-8 inline-flex gap-2 sm:gap-4 items-center justify-center text-sm sm:text-lg font-extrabold tracking-wide uppercase">
                                            <x-ikon name="sparkle" class="size-[13px]" />{{ $kartu['nama'] }}<x-ikon name="sparkle" class="size-[13px]" />
                                        </span>
                                    </span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
                {{-- ruang ul.splide__pagination rujukan (16 px), lihat carousel produk di atas --}}
                <div class="h-4" aria-hidden="true"></div>
            </div>
        </div>
    </section>

    {{-- 8. Tabel banding (rujukan: "How we snack up"; banding dengan merek lain diganti banding dua cara pesan di toko ini) --}}
    @php
        $baris = [
            ['Harga sama untuk semua cara pesan', 'ya', 'ya'],
            ['Ongkir langsung terlihat', 'ya', 'Dihitung admin'],
            ['Bayar QRIS, transfer bank, e-wallet', 'ya', 'Transfer manual'],
            ['Status dan resi bisa dicek sendiri', 'ya', 'Lewat chat'],
            ['Bisa tanya-tanya dulu', 'Tombol WhatsApp', 'ya'],
        ];
    @endphp
    <section class="py-16 md:py-18" aria-labelledby="judul-banding">
        <div class="md:container px-gutter xl:grid xl:grid-cols-12 gap-gutter">
            <div class="xl:col-start-2 col-span-10">
                <div class="w-full lg:w-2/3 xl:w-1/2 xl:max-w-124 mx-auto text-center space-y-4 pb-16 md:pb-18">
                    <div class="max-w-72 mx-auto md:max-w-full">
                        <h2 id="judul-banding" class="heading-lg relative">Pesan lewat web atau WhatsApp?</h2>
                    </div>
                    <div class="body-lg relative"><p>Dua-duanya bisa dan harganya sama. Ini bedanya, supaya kamu pilih yang paling enak.</p></div>
                </div>
                {{-- tiap baris role="row" (axe aria-required-children/parent) memakai subgrid, jadi sel tetap sejajar di
                     kolom grid induk dan padding *:p-* tetap berlaku ke sel seperti sebelumnya --}}
                <div class="-mx-gutter md:mx-0 grid grid-cols-[1.5fr_1.2fr_1.2fr] sm:grid-cols-3" role="table" aria-label="Banding cara pesan">
                    <div class="col-span-3 grid grid-cols-subgrid *:p-2 md:*:p-4 lg:*:p-5.5" role="row">
                    <div role="columnheader"><span class="sr-only">Hal</span></div>
                    <div class="bg-bright-yellow/20 border-x-2 border-primary/20 text-center flex flex-col items-center justify-center gap-1 font-bold py-3 rounded-t-2xl" role="columnheader">
                        {{-- tiga bintang kecil di sekitar logo seperti header kolom rujukan (dekorasi, aria-hidden) --}}
                        <span class="relative inline-block">
                            <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" alt="Logo {{ $store['name'] }}" aria-hidden="true" width="256" height="256" loading="lazy" class="size-12 md:size-16 rounded-full">
                            <x-ikon name="sparkle" class="absolute size-3 md:size-4 -top-1 -right-5 md:-right-7 text-bright-orange" />
                            <x-ikon name="sparkle" class="absolute size-2 md:size-2.5 top-6 md:top-8 -right-7 md:-right-10 text-bright-orange" />
                            <x-ikon name="sparkle" class="absolute size-2 md:size-2.5 top-8 md:top-10 -left-6 md:-left-9 text-bright-orange" />
                        </span>
                        <span class="text-sm md:text-base">Pesan di web</span>
                    </div>
                    <div class="text-center flex items-center justify-center flex-col body-xl font-bold py-3 !leading-snug" role="columnheader">Pesan lewat WhatsApp</div>
                    </div>
                    @foreach ($baris as [$hal, $web, $wa])
                        <div class="col-span-3 grid grid-cols-subgrid *:p-2 md:*:p-4 lg:*:p-5.5" role="row">
                        <div class="border-t-2 border-primary/20 py-3 body-lg md:body-xl font-bold flex flex-wrap justify-center items-start flex-col" role="rowheader">
                            <div class="ml-gutter md:ml-0">{{ $hal }}</div>
                        </div>
                        <div class="border-t-2 border-x-2 border-primary/20 bg-bright-yellow/20 py-3 text-center flex flex-wrap items-center justify-center" role="cell">
                            @if ($web === 'ya')
                                {{-- ilustrasi jempol 50x54 seperti ikon tabel rujukan (dulu lingkaran centang 48 px; baris jadi 100 px seperti rujukan) --}}
                                <span class="flex"><x-shop.jempol class="w-10 h-11 md:w-12.5 md:h-13.5" /><span class="sr-only">Ya</span></span>
                            @else
                                <span class="body-sm md:body-md lg:body-lg">{{ $web }}</span>
                            @endif
                        </div>
                        <div class="border-t-2 border-primary/20 py-3 text-center flex flex-wrap items-center justify-center" role="cell">
                            @if ($wa === 'ya')
                                <span class="flex"><x-shop.jempol redup class="w-10 h-11 md:w-12.5 md:h-13.5" /><span class="sr-only">Ya</span></span>
                            @else
                                <span class="body-sm md:body-md lg:body-lg">{{ $wa }}</span>
                            @endif
                        </div>
                        </div>
                    @endforeach
                    <div class="col-span-3 grid grid-cols-subgrid *:p-2 md:*:p-4 lg:*:p-5.5" role="presentation">
                    <div class="border-t-2 border-primary/20 min-h-8" role="presentation"></div>
                    <div class="border-t-2 border-x-2 border-primary/20 bg-bright-yellow/20 py-3 text-center min-h-8 rounded-b-2xl" role="presentation"></div>
                    <div class="border-t-2 border-primary/20 min-h-8" role="presentation"></div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- 9. Section foto dan teks berlatar lavender (rujukan: "Healthier. Tastier. Hard to put down-ier.") --}}
    {{-- padding bawah desktop 4rem dan tinggi minimal 813 px = CSS variable section rujukan (--padding-bottom-desktop,
         --min-height); dulu 3rem dan 600 px, jadi section 762 lawan 925 px di 1440 --}}
    <section class="pt-12 pb-12 lg:pb-16" aria-labelledby="judul-split">
        <div class="md:container">
            <div class="grid grid-cols-1 lg:grid-cols-2 lg:gap-gutter md:rounded-3xl overflow-hidden lg:min-h-[813px]" style="background: #DDB6E3;">
                <div class="relative lg:order-2 overflow-hidden bg-black lg:rounded-3xl">
                    <img src="{{ \App\Support\Aset::url('img/desain/split-keranjang-800.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/split-keranjang.webp', [800, 1200], 1600) }}"
                         sizes="(min-width: 1024px) 50vw, 100vw" alt="Kantong-kantong camilan Teh Erma Snack di dalam keranjang rotan" loading="lazy" width="1600" height="1600" class="object-cover size-full">
                </div>
                <div class="flex flex-col justify-center items-center space-y-6 py-8 xl:pt-16 xl:pb-18 px-gutter relative z-0">
                    <div class="lg:max-w-125 xl:max-w-138 rte">
                        <h2 id="judul-split" class="heading-lg-alt relative">Renyah. Gurih. Bikin nambah.</h2>
                        <div class="relative rte">
                            <p>Teh Erma Snack menyiapkan aneka camilan kering dari Cilacap: keripik, kerupuk, dan snack gurih untuk teman ngeteh, bekal sekolah, oleh-oleh, atau stok jualan.</p>
                        </div>
                        <ul class="space-y-2">
                            <li>Dikemas dalam kantong zip yang bisa ditutup lagi</li>
                            <li>Ongkir dan pilihan kurir terlihat sebelum bayar</li>
                            <li>Melayani pesanan eceran dan reseller</li>
                        </ul>
                        <div class="pt-2 lg:pt-4 flex gap-4 lg:gap-6 flex-wrap flex-col items-start">
                            <a href="{{ route('page.fixed', 'tentang-kami') }}" class="button button-white">
                                {{-- sama dengan tombol kartu yang sama di halaman produk; "Tentang kami" sudah dipakai menu header
                                     dan footer (anchor text kembar, Seobility 22 Okt 2026) --}}
                                <span class="relative z-[1]">Kenalan dengan kami</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</x-layouts.shop>
