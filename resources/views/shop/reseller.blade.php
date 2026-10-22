{{-- Pendaftaran reseller. Bentuk halaman mengikuti kartu split bergradasi rujukan; isi hanya fakta program reseller toko ini. --}}
@php
    $aktif = (bool) \App\Support\Settings::get('reseller.enabled', true);
    $minPertama = \App\Support\Settings::get('reseller.min_first_order_qty');
    $kota = \App\Support\Seo::city();
    $judulPenuh = \App\Support\Seo::pickTitle('Reseller camilan '.$kota.': harga khusus | '.$store['name'], 'Reseller camilan '.$kota.' | '.$store['name'], 'Reseller | '.$store['name']);
    $deskripsi = \App\Support\Seo::sentences([
        'Jadi reseller camilan '.$store['name'].' dari '.$kota.': harga khusus reseller, dari kota mana pun.',
        (string) \App\Support\Settings::get('reseller.summary'),
        'Daftar lewat formulir, admin menghubungi lewat WhatsApp.',
    ]);
@endphp
<x-layouts.shop :full-title="$judulPenuh" judul-app="Jadi reseller" :description="$deskripsi"
                :jsonld="[\App\Support\StructuredData::webPage('WebPage', 'Reseller '.$store['name'], route('reseller'), $deskripsi)]">
    <x-shop.breadcrumb :items="[['Reseller', null]]" />

    <section class="container pb-12">
        <div class="grid lg:grid-cols-2 rounded-[1.25rem] overflow-hidden">
            <div class="relative bg-linear-to-r from-gradient-start to-gradient-end px-6 py-12 md:px-12 lg:px-16 flex flex-col justify-center gap-6">
                <x-ikon name="sparkle" class="size-4 text-white absolute top-8 left-8" />
                <h1 class="heading-xl">Jualan camilan Teh Erma Snack</h1>
                <div class="body-lg max-w-lg rte">
                    <p>{{ \App\Support\Settings::get('reseller.summary') }}</p>
                    <ul>
                        <li>Harga khusus reseller, dikirim admin lewat WhatsApp</li>
                        <li>Bisa dari kota mana pun, dikirim lewat kurir pilihanmu</li>
                        @if ($minPertama)
                            <li>Pesanan pertama minimal {{ $minPertama }} bungkus</li>
                        @endif
                    </ul>
                </div>
            </div>
            <div class="relative min-h-72 lg:min-h-[32rem] bg-cream-500">
                <img src="{{ \App\Support\Aset::url('img/desain/split-keranjang-800.webp') }}" srcset="{{ \App\Support\Aset::srcset('img/desain/split-keranjang.webp', [800, 1200], 1600) }}"
                     sizes="(min-width: 1024px) 50vw, 100vw" alt="Kantong-kantong camilan Teh Erma Snack di dalam keranjang rotan" class="absolute inset-0 size-full object-cover" loading="lazy">
            </div>
        </div>
    </section>

    <section class="container pb-16 lg:pb-24" aria-labelledby="judul-daftar-reseller">
        <div class="max-w-2xl mx-auto space-y-8">
            <h2 id="judul-daftar-reseller" class="heading-lg text-center">Isi formulir pendaftaran</h2>

            @if (session('status'))
                <div class="rounded-2xl bg-accent-200 px-5 py-4 font-medium" role="status">{{ session('status') }}</div>
            @endif

            @if (! $aktif)
                <p class="rounded-2xl bg-cream-500 px-5 py-4 text-center">Pendaftaran reseller sedang ditutup. <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Tanya lewat WhatsApp</a> kapan dibuka lagi.</p>
            @else
                {{-- penanda tiap kolom dari ResellerController::rules() (heuristic STANDAR U); error ditempel di kolomnya dan
                     diringkas di dekat tombol (STANDAR F) --}}
                <form id="form-reseller" method="post" action="{{ route('reseller.store') }}" class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5" novalidate
                      x-data x-on:input="bersihkanGalat($event.target)" x-on:change="bersihkanGalat($event.target)">
                    @csrf
                    {{-- jebakan bot: manusia tidak melihat field ini --}}
                    <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                    <x-shop.keterangan-wajib />
                    <div class="grid sm:grid-cols-2 gap-4">
                        @foreach ([
                            'name' => ['type' => 'text', 'autocomplete' => 'name', 'maxlength' => 100],
                            'phone' => ['type' => 'tel', 'autocomplete' => 'tel', 'inputmode' => 'tel', 'maxlength' => 25, 'placeholder' => '0812-3456-7890'],
                            'city' => ['type' => 'text', 'autocomplete' => 'address-level2', 'maxlength' => 100],
                            'email' => ['type' => 'email', 'autocomplete' => 'email', 'inputmode' => 'email', 'maxlength' => 150],
                            'business_type' => ['type' => 'text', 'autocomplete' => 'off', 'maxlength' => 60, 'placeholder' => 'Warung, toko oleh-oleh, online'],
                            'sales_channel' => ['type' => 'text', 'autocomplete' => 'off', 'maxlength' => 120, 'placeholder' => 'Shopee, Instagram, warung sendiri'],
                        ] as $nama => $atr)
                            <div>
                                <x-shop.label :for="$kolom[$nama][1]" :penanda="$penanda[$nama]">{{ $kolom[$nama][0] }}</x-shop.label>
                                <input id="{{ $kolom[$nama][1] }}" name="{{ $nama }}" value="{{ old($nama, $nama === 'phone' ? request('wa') : null) }}" class="field"
                                       @foreach ($atr as $a => $v) {{ $a }}="{{ $v }}" @endforeach
                                       @if ($penanda[$nama] === 'wajib') required aria-required="true" @endif
                                       @error($nama) aria-invalid="true" aria-describedby="galat-{{ $nama }}" @enderror>
                                @error($nama)<p id="galat-{{ $nama }}" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                            </div>
                        @endforeach
                    </div>
                    <div>
                        <x-shop.label :for="$kolom['message'][1]" :penanda="$penanda['message']">{{ $kolom['message'][0] }}</x-shop.label>
                        <textarea id="{{ $kolom['message'][1] }}" name="message" rows="3" class="field" maxlength="1000" placeholder="Ceritakan rencana jualanmu"
                                  @error('message') aria-invalid="true" aria-describedby="galat-message" @enderror>{{ old('message') }}</textarea>
                        @error('message')<p id="galat-message" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="flex items-start gap-3 text-sm cursor-pointer">
                            <input id="{{ $kolom['consent'][1] }}" type="checkbox" name="consent" value="1" class="mt-0.5 accent-primary size-4 shrink-0" @checked(old('consent'))
                                   @if ($penanda['consent'] === 'wajib') required aria-required="true" @endif @error('consent') aria-invalid="true" aria-describedby="galat-consent" @enderror>
                            <span>Saya setuju dihubungi lewat WhatsApp untuk pendaftaran reseller, dan sudah membaca <a href="{{ route('page.fixed', 'kebijakan-privasi') }}" target="_blank" class="font-bold underline">Kebijakan Privasi</a>.<x-shop.tanda :penanda="$penanda['consent']" /></span>
                        </label>
                        @error('consent')<p id="galat-consent" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <x-shop.ringkasan-galat :kolom="$kolom" :galat="$errors" />
                    <button type="submit" class="button button-primary w-full"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Kirim pendaftaran</span><x-ikon name="sparkle" class="size-3" /></button>
                </form>
            @endif
        </div>
    </section>

    <x-shop.testimonials />
</x-layouts.shop>
