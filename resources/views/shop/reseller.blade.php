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
<x-layouts.shop :full-title="$judulPenuh" :description="$deskripsi"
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
                <form method="post" action="{{ route('reseller.store') }}" class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5" novalidate>
                    @csrf
                    {{-- jebakan bot: manusia tidak melihat field ini --}}
                    <div class="hidden" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="rs-nama" class="label">Nama</label>
                            <input id="rs-nama" name="name" type="text" value="{{ old('name') }}" class="field" autocomplete="name" maxlength="100" required @error('name') aria-invalid="true" @enderror>
                            @error('name')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="rs-hp" class="label">Nomor WhatsApp</label>
                            <input id="rs-hp" name="phone" type="tel" value="{{ old('phone', request('wa')) }}" class="field" inputmode="tel" autocomplete="tel" placeholder="0812-3456-7890" maxlength="25" required @error('phone') aria-invalid="true" @enderror>
                            @error('phone')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="rs-kota" class="label">Kota</label>
                            <input id="rs-kota" name="city" type="text" value="{{ old('city') }}" class="field" autocomplete="address-level2" maxlength="100" required @error('city') aria-invalid="true" @enderror>
                            @error('city')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="rs-email" class="label">Email <span class="normal-case font-medium tracking-normal">(opsional)</span></label>
                            <input id="rs-email" name="email" type="email" value="{{ old('email') }}" class="field" autocomplete="email" maxlength="150" @error('email') aria-invalid="true" @enderror>
                            @error('email')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label for="rs-usaha" class="label">Jenis usaha <span class="normal-case font-medium tracking-normal">(opsional)</span></label>
                            <input id="rs-usaha" name="business_type" type="text" value="{{ old('business_type') }}" class="field" placeholder="Warung, toko oleh-oleh, online" maxlength="60">
                        </div>
                        <div>
                            <label for="rs-tempat" class="label">Tempat jualan <span class="normal-case font-medium tracking-normal">(opsional)</span></label>
                            <input id="rs-tempat" name="sales_channel" type="text" value="{{ old('sales_channel') }}" class="field" placeholder="Shopee, Instagram, warung sendiri" maxlength="120">
                        </div>
                    </div>
                    <div>
                        <label for="rs-pesan" class="label">Pesan <span class="normal-case font-medium tracking-normal">(opsional)</span></label>
                        <textarea id="rs-pesan" name="message" rows="3" class="field" maxlength="1000" placeholder="Ceritakan rencana jualanmu">{{ old('message') }}</textarea>
                    </div>
                    <label class="flex items-start gap-3 text-sm cursor-pointer">
                        <input type="checkbox" name="consent" value="1" class="mt-0.5 accent-primary size-4 shrink-0" @checked(old('consent')) @error('consent') aria-invalid="true" @enderror>
                        <span>Saya setuju dihubungi lewat WhatsApp untuk pendaftaran reseller, dan sudah membaca <a href="{{ route('page.fixed', 'kebijakan-privasi') }}" target="_blank" class="font-bold underline">Kebijakan Privasi</a>.</span>
                    </label>
                    @error('consent')<p class="text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    <button type="submit" class="button button-primary w-full"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Kirim pendaftaran</span><x-ikon name="sparkle" class="size-3" /></button>
                </form>
            @endif
        </div>
    </section>

    <x-shop.testimonials />
</x-layouts.shop>
