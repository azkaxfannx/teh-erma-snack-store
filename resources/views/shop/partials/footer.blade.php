{{-- Footer: struktur, ukuran, dan aset melayang mengikuti footer lesserevil.com. Kartu "newsletter" mereka diganti
     kartu pendaftaran reseller (fitur yang memang ada di toko ini), dan identitas penjual ditampilkan (PP 80/2019 Pasal 13). --}}
<footer>
    <x-marquee />

    {{-- pb-28 di bawah lg: baris terakhir footer berhenti di atas tombol WhatsApp melayang (sebelumnya link legal
         tertutup tombol itu di 320 sampai 768, audit 16 Okt 2026) --}}
    <div class="bg-primary text-white pt-8 pb-28 lg:pb-8 xl:pb-11 xl:pt-16 2xl:pt-18 overflow-hidden">
        <div class="max-w-[1636px] mx-auto px-6 lg:px-8 space-y-6 lg:space-y-8">
            <div class="bg-accent-200 relative text-primary rounded-3xl px-6 py-8 lg:py-12 xl:py-13 grid grid-cols-6 gap-6 lg:gap-gutter lg:grid-cols-12 lg:min-h-80">
                <div class="static order-last md:relative col-span-4 col-start-3 md:col-span-2 md:col-start-5 lg:col-span-3 xl:col-span-2 lg:col-start-1 lg:order-first">
                    {{-- hiasan: alt untuk perayap (Seobility menghitung alt="" sebagai gambar tanpa alt), aria-hidden untuk pembaca layar --}}
                    <div class="animate-drift relative" aria-hidden="true">
                        <div class="absolute -bottom-20 -right-16 md:-bottom-28 md:-right-6 lg:left-0 lg:right-auto lg:bottom-auto lg:-top-8 max-w-[180px] md:max-w-[208px]">
                            <img class="block relative z-10 w-full h-auto rotate-[-8deg]" src="{{ \App\Support\Aset::url('img/desain/maskot-kantong-360.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/maskot-kantong.webp', [360], 700) }}" sizes="208px" alt="Kantong camilan Teh Erma Snack berisi snack kondang" width="700" height="714" loading="lazy">
                            <div class="absolute inset-0 -z-[1] bg-radial from-cream-500/70 from-20% to-60% to-cream-500/0 rotate-10"></div>
                        </div>
                    </div>
                </div>
                <div class="col-span-full lg:col-span-8 xl:col-span-5 lg:col-start-4 xl:col-start-3">
                    {{-- h2: di halaman tanpa h2 (keranjang, cek pesanan, kontak) h3 di sini meloncati level heading --}}
                    <h2 class="font-bold text-2xl lg:text-[1.875rem] mb-3">Mau jualan camilan Teh Erma?</h2>
                    <p class="mb-7">Kami menerima reseller dari kota mana pun. Tinggalkan nomor WhatsApp, admin akan menghubungimu dengan daftar harga dan syaratnya.</p>
                    {{-- jalan pintas ke form reseller: nomor ini hanya mengisi kolom WhatsApp di sana (boleh kosong), jadi tanpa
                         penanda; tanda wajibnya ada di form reseller --}}
                    {{-- ukuran dan posisi disalin dari form newsletter footer rujukan yang diukur (alat/rujukan/bedah-form-baris.mjs,
                         16 Okt 2026): jarak teks ke form 28 px, label 25 px total (line-height 19 + pb 6), kolom 64 px tepi
                         1 px, tombol 56 px SEGARIS tepi bawah dengan kolom
                         (align-self flex-end), jarak 14/15 px; di HP tombol turun dan selebar kolom. Dulu tombol self-start
                         menempel ke atas LABEL, 28 px lebih tinggi dari tengah kolom (heuristic STANDAR BJ, gate sebaris di
                         alat/uji/audit-section.mjs) --}}
                    <form action="{{ route('reseller') }}" method="get" class="flex flex-col sm:flex-row gap-3.5 sm:gap-[15px]">
                        <label class="flex-1 min-w-0">
                            <span class="block font-bold leading-[19px] pb-1.5">Nomor WhatsApp</span>
                            <input type="tel" name="wa" inputmode="tel" autocomplete="tel" placeholder="0812-3456-7890" class="field !rounded-2xl !border !border-cream-900 h-16 !py-0" data-penanda="pintasan">
                        </label>
                        <button type="submit" class="button button-primary-solid !rounded-[82px] !py-[1.125rem] !px-11 !text-base !leading-none w-full sm:w-auto sm:self-end">Daftar</button>
                    </form>
                </div>
                <nav class="col-span-full md:col-span-3 2xl:col-span-2 lg:col-start-4 xl:col-start-8" aria-label="Menu footer">
                    {{-- teks sr-only pembeda: label yang sama ada di menu header dan remah roti, dan perayap menghitungnya sebagai
                         anchor text kembar (Seobility 22 Okt 2026). Yang terlihat tidak berubah --}}
                    <ul class="flex flex-col space-y-6">
                        <li><a href="{{ route('products.index') }}" class="text-primary uppercase font-bold text-xl transition underline-offset-[3px] interactive:underline">Produk<span class="sr-only">, {{ $store['name'] }}</span></a></li>
                        <li><a href="{{ route('reseller') }}" class="text-primary uppercase font-bold text-xl transition underline-offset-[3px] interactive:underline">Reseller<span class="sr-only">, {{ $store['name'] }}</span></a></li>
                        <li><a href="{{ route('page.fixed', 'tentang-kami') }}" class="text-primary uppercase font-bold text-xl transition underline-offset-[3px] interactive:underline">Tentang kami<span class="sr-only">, {{ $store['name'] }}</span></a></li>
                    </ul>
                </nav>
                <div class="col-span-full md:col-span-3 lg:col-span-4 lg:col-start-8 xl:col-span-2 2xl:col-span-3">
                    <nav aria-label="Bantuan">
                        <ul class="flex flex-col space-y-2">
                            <li><a href="{{ route('page.fixed', 'cara-pesan') }}" class="inline-block text-primary text-base leading-[28px] transition underline-offset-[5px] interactive:underline">Cara pesan<span class="sr-only">, {{ $store['name'] }}</span></a></li>
                            <li><a href="{{ route('order.lookup') }}" class="inline-block text-primary text-base leading-[28px] transition underline-offset-[5px] interactive:underline">Cek pesanan<span class="sr-only"> dan nomor resi</span></a></li>
                            <li><a href="{{ route('faq') }}" class="inline-block text-primary text-base leading-[28px] transition underline-offset-[5px] interactive:underline">FAQ</a></li>
                            <li><a href="{{ route('contact') }}" class="inline-block text-primary text-base leading-[28px] transition underline-offset-[5px] interactive:underline">Kontak<span class="sr-only">, {{ $store['name'] }}</span></a></li>
                        </ul>
                    </nav>
                </div>
            </div>

            <div class="relative flex flex-col items-center mt-12">
                {{-- nama link dari alt (beda dari logo header, yang alt-nya "Logo ..."), bukan aria-label: perayap membaca alt
                     sebagai anchor text --}}
                <a href="{{ route('home') }}" class="block size-[8.5rem] md:size-[9.9375rem] rounded-full">
                    <img src="{{ \App\Support\Aset::url('img/logo-256.webp') }}" srcset="{{ \App\Support\Aset::url('img/logo-256.webp') }} 256w, {{ \App\Support\Aset::url('img/logo-512.webp') }} 512w" sizes="(min-width: 768px) 159px, 136px"
                         alt="{{ $store['name'] }}, kembali ke beranda" width="512" height="512" loading="lazy" class="size-full rounded-full">
                </a>
                {{-- di bawah md potongan ketempling duduk di kiri logo: posisi rujukan (kiri bawah) menimpa baris alamat penjual,
                     baris yang tidak ada di rujukan dan panjangnya mengikuti alamat di pengaturan (audit 16 Okt 2026). Baris logo
                     hanya berisi logo, jadi tempat ini tetap kosong berapa pun panjang alamat dan jumlah ikon sosial --}}
                <div class="md:hidden pointer-events-none animate-drift absolute z-[1] size-[62px] -left-8 top-9" style="--animation-duration: 7000ms" aria-hidden="true">
                    <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-ketempling-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-ketempling.webp', [200], 400) }}" sizes="62px" width="400" height="399" alt="Sekeping ketempling" loading="lazy">
                </div>
                <ul class="flex flex-row flex-wrap justify-center gap-x-3 gap-y-3 my-8" role="list">
                    <li class="size-10 xl:size-9 rounded-full border-2 border-black xl:border-primary bg-accent text-primary interactive:bg-white transition-all duration-200">
                        <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="flex items-center justify-center size-full"><x-ikon name="whatsapp" class="size-6" /><span class="sr-only">WhatsApp</span></a>
                    </li>
                    <li class="size-10 xl:size-9 rounded-full border-2 border-black xl:border-primary bg-accent text-primary interactive:bg-white transition-all duration-200">
                        <a href="mailto:{{ $store['email'] }}" class="flex items-center justify-center size-full"><x-ikon name="mail" class="size-5" /><span class="sr-only">Email</span></a>
                    </li>
                    @foreach (['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'shopee' => 'Shopee'] as $key => $label)
                        @if (! empty($store['social'][$key]))
                            <li class="size-10 xl:size-9 rounded-full border-2 border-black xl:border-primary bg-accent text-primary interactive:bg-white transition-all duration-200">
                                <a href="{{ $store['social'][$key] }}" target="_blank" rel="noopener" class="flex items-center justify-center size-full"><x-ikon :name="$key" class="size-5" /><span class="sr-only">{{ $label }}</span></a>
                            </li>
                        @endif
                    @endforeach
                </ul>
                {{-- tombol bagikan halaman yang sedang dibuka (owner 22 Okt 2026, Seobility "social sharing"); halaman noindex
                     (keranjang, checkout, pesanan) dan halaman produk (punya baris sendiri) tidak memakainya --}}
                @if (($bagikanDiFooter ?? true) && ! ($noindex ?? false))
                    <x-shop.bagikan gelap class="justify-center -mt-2 mb-8" :url="$canonicalUrl" :judul="$fullTitle" label="Bagikan halaman ini" />
                @endif
            </div>

            <div class="text-center text-xs md:text-sm space-y-4 relative">
                <p class="text-white/85 leading-relaxed">
                    <strong class="text-white">{{ $store['name'] }}</strong> &middot; {{ $store['address'] }}<br class="hidden sm:block">
                    WhatsApp <a href="{{ $store['waLink'] }}" class="underline underline-offset-2">{{ $store['waDisplay'] }}</a> &middot;
                    Email <a href="mailto:{{ $store['email'] }}" class="underline underline-offset-2">{{ $store['email'] }}</a>
                </p>
                <nav class="space-y-2" aria-label="Kebijakan">
                    <ul class="flex flex-wrap justify-center gap-y-4 gap-x-8">
                        @foreach (($footerPages['legal'] ?? []) as $page)
                            {{-- sr-only pembeda: judul kebijakan yang sama juga dipakai link di isi halaman dan "Halaman lain" --}}
                            <li><a href="{{ in_array($page['slug'], \App\Models\Page::FIXED_SLUGS, true) ? route('page.fixed', $page['slug']) : route('page', $page['slug']) }}" class="inline-block py-1 text-white hover:text-white/80 focus-visible:text-white/80">{{ $page['title'] }}<span class="sr-only">, {{ $store['name'] }}</span></a></li>
                        @endforeach
                    </ul>
                </nav>
                <div class="hidden md:block pointer-events-none animate-drift absolute z-[1] size-[87px] left-4 bottom-32" style="--animation-duration: 7000ms" aria-hidden="true">
                    <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-ketempling-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-ketempling.webp', [200], 400) }}" sizes="87px" width="400" height="399" alt="Sekeping ketempling" loading="lazy">
                </div>
                <div class="pointer-events-none animate-drift absolute z-[1] w-[52px] h-[52px] bottom-72 right-[1%] md:right-28 md:bottom-48 md:w-20 md:h-[70px]" style="--animation-duration: 4000ms" aria-hidden="true">
                    <img class="object-contain block w-full h-auto" src="{{ \App\Support\Aset::url('img/desain/potongan-tahu-bulat-200.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/potongan-tahu-bulat.webp', [200], 400) }}" sizes="(min-width: 768px) 80px, 52px" width="400" height="396" alt="Sebutir tahu bulat" loading="lazy">
                </div>
                <div class="text-white/85">&copy; {{ now()->year }} <a href="{{ route('home') }}" class="text-white">{{ $store['name'] }}</a></div>
            </div>
        </div>
    </div>

    {{-- Tombol kembali ke atas (heuristic STANDAR BG). Posisinya fixed, menumpuk tepat di atas tombol WhatsApp melayang
         (layouts/shop.blade.php): segaris tengahnya, jarak 12 px. Di dalam footer supaya ada di landmark (axe region) dan
         urutan bacanya di ujung halaman, tempat tombol ini memang dipakai. Tersembunyi (display none, keluar dari urutan
         Tab) sampai halaman digulir 1,5 layar, jadi halaman pendek tidak pernah menampilkannya --}}
    <div x-data="keAtas" x-init="ukur()" x-on:scroll.window.passive="ukur()" x-on:resize.window="ukur()">
        <button type="button" data-melayang x-show="tampil" x-transition.opacity.duration.200ms style="display: none" x-on:click="naik()"
                class="fixed z-30 right-5 bottom-[calc(5.25rem+env(safe-area-inset-bottom))] lg:right-7 lg:bottom-[5.75rem] size-12 rounded-full bg-white border-2 border-primary text-primary flex items-center justify-center shadow-[-2px_4px_0_0_#602A78] transition-transform duration-150 interactive:-translate-y-0.5"
                aria-label="Kembali ke atas">
            <x-ikon name="arrow-up" class="size-5" />
        </button>
    </div>
</footer>
