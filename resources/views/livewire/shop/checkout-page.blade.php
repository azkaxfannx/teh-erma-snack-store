{{-- Checkout tamu satu halaman. Kiri: langkah bernomor; kanan: ringkasan. Angka awal ringkasan berasal dari
     OrderPricing::quote yang sama dengan tagihan pembayaran; ongkir dan total dihitung ulang Alpine di browser saat kurir
     atau cara terima diganti, tanpa request (heuristic STANDAR BF). Penanda kolom (bintang dan "(opsional)") diturunkan
     dari rules() komponen lewat App\Support\Penanda (heuristic STANDAR U). --}}
@php
    $quote = $this->quote;
    $delivery = $fulfillment === 'delivery';
    $opsi = $this->rates['options'];
    $ratesError = $this->rates['error'];
    $dipilih = $this->selectedOption;
    $kolom = $this::KOLOM;
    // penanda tiap kolom dari rules() pada state tempat kolom itu terlihat (alamat dan kurir: dikirim kurir; penerima: dicentang)
    $kirim = ['fulfillment' => 'delivery'];
    $penerima = ['fulfillment' => 'delivery', 'differentRecipient' => true];
    $p = [
        'name' => $this->penanda('name'),
        'phone' => $this->penanda('phone'),
        'email' => $this->penanda('email'),
        'destinationId' => $this->penandaJika('destinationId', $kirim),
        'addressLine' => $this->penandaJika('addressLine', $kirim),
        'recipientName' => $this->penandaJika('recipientName', $penerima),
        'recipientPhone' => $this->penandaJika('recipientPhone', $penerima),
        // daftar kurir hanya tampil sesudah tujuan dipilih: tanda dihitung pada state itu
        'courierKey' => $this->penandaJika('courierKey', [...$kirim, 'destinationId' => $destinationId ?: 1]),
        'notes' => $this->penanda('notes'),
        'agree' => $this->penanda('agree'),
    ];
    $wajib = fn (string $k): bool => $p[$k] === \App\Support\Penanda::WAJIB;
    $ringkasan = $this->ringkasan();
    $sembunyi = 'style="display: none"';
@endphp
<div x-data="{ cara: $wire.entangle('fulfillment'), beda: $wire.entangle('differentRecipient'), kurir: $wire.entangle('courierKey') }"
     x-on:input="bersihkanGalat($event.target)" x-on:change="bersihkanGalat($event.target)">
    <x-shop.breadcrumb :items="[['Keranjang', route('cart.show')], ['Checkout', null]]" />

    <section class="container pb-16 lg:pb-24">
        <h1 class="heading-xl text-center">Checkout</h1>
        {{-- di bawah judul, bukan tepat di atas fieldset pertama: legend fieldset dirender setengah di atas tepi fieldset
             dan menimpa kalimat yang terlalu dekat (terlihat di screenshot audit 1440, 16 Okt 2026) --}}
        <x-shop.keterangan-wajib class="text-center pt-3 pb-10 lg:pb-14" />

        <form wire:submit="placeOrder" class="grid lg:grid-cols-12 gap-gutter items-start" novalidate>
            <div class="lg:col-span-7 space-y-10">

                {{-- 1. Kontak --}}
                <fieldset class="space-y-4">
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">1</span>Kontak</legend>
                    <div>
                        <x-shop.label for="co-nama" :penanda="$p['name']">{{ $kolom['name'][0] }}</x-shop.label>
                        <input id="co-nama" type="text" class="field" wire:model="name" autocomplete="name" maxlength="100"
                               @if ($wajib('name')) aria-required="true" @endif @error('name') aria-invalid="true" aria-describedby="galat-name" @enderror>
                        @error('name')<p id="galat-name" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <x-shop.label for="co-hp" :penanda="$p['phone']">{{ $kolom['phone'][0] }}</x-shop.label>
                            <input id="co-hp" type="tel" class="field" wire:model="phone" autocomplete="tel" inputmode="tel" placeholder="0812-3456-7890" maxlength="25"
                                   @if ($wajib('phone')) aria-required="true" @endif @error('phone') aria-invalid="true" aria-describedby="galat-phone" @else aria-describedby="bantu-hp" @enderror>
                            @error('phone')<p id="galat-phone" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@else<p id="bantu-hp" class="mt-1.5 text-xs text-night-sky-300">Untuk kabar pengiriman. Juga dipakai untuk cek pesanan.</p>@enderror
                        </div>
                        <div>
                            <x-shop.label for="co-email" :penanda="$p['email']">{{ $kolom['email'][0] }}</x-shop.label>
                            <input id="co-email" type="email" class="field" wire:model="email" autocomplete="email" inputmode="email" maxlength="150"
                                   @if ($wajib('email')) aria-required="true" @endif @error('email') aria-invalid="true" aria-describedby="galat-email" @enderror>
                            @error('email')<p id="galat-email" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- 2. Cara terima (selalu terpilih salah satu, jadi tanpa penanda) --}}
                <fieldset class="space-y-4">
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">2</span>Cara terima</legend>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3 rounded-2xl border-2 bg-white p-4 cursor-pointer has-[:checked]:border-primary has-[:checked]:theme-drop-shadow border-cream-900">
                            <input type="radio" name="cara-terima" value="delivery" x-model="cara" @checked($delivery) class="mt-1 accent-primary size-4" data-penanda="bawaan">
                            <span><span class="block font-bold">Dikirim kurir</span><span class="block text-sm">Ke seluruh Indonesia, ongkir sesuai alamat.</span></span>
                        </label>
                        @if ($pickupEnabled)
                            <label class="flex items-start gap-3 rounded-2xl border-2 bg-white p-4 cursor-pointer has-[:checked]:border-primary has-[:checked]:theme-drop-shadow border-cream-900">
                                <input type="radio" name="cara-terima" value="pickup" x-model="cara" @checked(! $delivery) class="mt-1 accent-primary size-4" data-penanda="bawaan">
                                <span><span class="block font-bold">Ambil sendiri</span><span class="block text-sm">Di {{ $store['address'] }}. Ongkir nol.</span></span>
                            </label>
                        @endif
                    </div>
                </fieldset>

                {{-- 3. Alamat (tetap dirender saat "Ambil sendiri", disembunyikan Alpine, supaya pindah cara terima tanpa request) --}}
                <fieldset class="space-y-4" x-show="cara === 'delivery'" @unless ($delivery) {!! $sembunyi !!} @endunless>
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">3</span>Alamat kirim</legend>

                    @if ($destinationId)
                        <div class="flex items-start justify-between gap-4 rounded-2xl bg-white border-2 border-primary p-4">
                            <div>
                                <p class="label !mb-1">{{ $kolom['destinationId'][0] }}</p>
                                <p class="font-bold">{{ $destinationLabel }}</p>
                            </div>
                            <button type="button" class="text-sm font-medium underline underline-offset-4 shrink-0" wire:click="clearDestination">Ganti</button>
                        </div>
                    @else
                        <div>
                            <x-shop.label for="co-tujuan" :penanda="$p['destinationId']">{{ $kolom['destinationId'][0] }}</x-shop.label>
                            <div class="flex gap-3">
                                <input id="co-tujuan" type="search" class="field" wire:model="destinationQuery" data-kolom="destinationId" wire:keydown.enter.prevent="searchDestination" placeholder="Contoh: Tambakreja atau 53213" maxlength="60" enterkeyhint="search"
                                       @if ($wajib('destinationId')) aria-required="true" @endif @if ($errors->has('destinationQuery') || $errors->has('destinationId')) aria-invalid="true" aria-describedby="galat-destinationQuery galat-destinationId" @else aria-describedby="bantu-tujuan" @endif>
                                <button type="button" class="button button-primary-solid !py-3 !px-5 !text-sm shrink-0" wire:click="searchDestination" wire:loading.attr="disabled" wire:target="searchDestination">
                                    <span wire:loading.remove wire:target="searchDestination">Cari</span>
                                    <span wire:loading wire:target="searchDestination">Mencari...</span>
                                </button>
                            </div>
                            @error('destinationQuery')<p id="galat-destinationQuery" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                            @error('destinationId')<p id="galat-destinationId" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                            @if (! $errors->has('destinationQuery') && ! $errors->has('destinationId'))
                                <p id="bantu-tujuan" class="mt-1.5 text-xs text-night-sky-300">Ketik nama kelurahan, kecamatan, atau kode pos, lalu tekan Cari.</p>
                            @endif
                        </div>
                        @if ($searched)
                            @if ($destinations === [])
                                <p class="text-sm rounded-2xl bg-cream-500 px-4 py-3">Alamat tidak ketemu. Coba nama kecamatan saja, atau kode pos. Masih tidak ketemu? <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Pesan lewat WhatsApp</a>.</p>
                            @else
                                <ul class="rounded-2xl bg-white border-2 border-cream-900 divide-y divide-cream-500 max-h-80 overflow-y-auto" aria-label="Hasil pencarian alamat">
                                    @foreach ($destinations as $d)
                                        <li>
                                            <button type="button" class="w-full text-left px-4 py-3 text-sm interactive:bg-cream-200" wire:click="chooseDestination({{ $d['id'] }})" wire:loading.attr="disabled" wire:target="chooseDestination">{{ $d['label'] }}</button>
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        @endif
                    @endif

                    <div>
                        <x-shop.label for="co-alamat" :penanda="$p['addressLine']">{{ $kolom['addressLine'][0] }}</x-shop.label>
                        <textarea id="co-alamat" rows="3" class="field" wire:model="addressLine" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, patokan" autocomplete="street-address"
                                  @if ($wajib('addressLine')) aria-required="true" @endif @error('addressLine') aria-invalid="true" aria-describedby="galat-addressLine" @enderror></textarea>
                        @error('addressLine')<p id="galat-addressLine" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>

                    <label class="flex items-center gap-3 text-sm font-medium cursor-pointer">
                        <input type="checkbox" x-model="beda" @checked($differentRecipient) class="accent-primary size-4" data-penanda="pilihan">
                        Penerimanya orang lain (kirim sebagai hadiah)
                    </label>
                    <div class="grid sm:grid-cols-2 gap-4" x-show="beda" @unless ($differentRecipient) {!! $sembunyi !!} @endunless>
                        <div>
                            <x-shop.label for="co-penerima" :penanda="$p['recipientName']">{{ $kolom['recipientName'][0] }}</x-shop.label>
                            <input id="co-penerima" type="text" class="field" wire:model="recipientName" maxlength="100" autocomplete="off"
                                   @if ($wajib('recipientName')) aria-required="true" @endif @error('recipientName') aria-invalid="true" aria-describedby="galat-recipientName" @enderror>
                            @error('recipientName')<p id="galat-recipientName" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <x-shop.label for="co-hp-penerima" :penanda="$p['recipientPhone']">{{ $kolom['recipientPhone'][0] }}</x-shop.label>
                            <input id="co-hp-penerima" type="tel" class="field" wire:model="recipientPhone" inputmode="tel" maxlength="25" autocomplete="off"
                                   @if ($wajib('recipientPhone')) aria-required="true" @endif @error('recipientPhone') aria-invalid="true" aria-describedby="galat-recipientPhone" @enderror>
                            @error('recipientPhone')<p id="galat-recipientPhone" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- 4. Kurir --}}
                <fieldset class="space-y-4" x-show="cara === 'delivery'" @unless ($delivery) {!! $sembunyi !!} @endunless>
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">4</span>{{ $kolom['courierKey'][0] }}<x-shop.tanda :penanda="$p['courierKey']" /></legend>
                    <p class="text-sm rounded-2xl bg-cream-500 px-4 py-3" wire:loading.block wire:target="chooseDestination,clearDestination" role="status">Mengambil pilihan kurir dan ongkir...</p>
                    <div wire:loading.remove wire:target="chooseDestination,clearDestination">
                        @if (! $destinationId)
                            <p class="text-sm rounded-2xl bg-cream-500 px-4 py-3">Pilih kelurahan atau kecamatan dulu, nanti pilihan kurir dan ongkirnya muncul di sini.</p>
                        @elseif ($ratesError)
                            <p class="text-sm rounded-2xl bg-accent-200 px-4 py-3" role="alert">{{ $ratesError }} <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Chat WhatsApp</a></p>
                        @else
                            <div id="co-kurir" class="space-y-3 outline-none" role="radiogroup" data-kolom="courierKey" aria-label="Pilihan kurir" @if ($wajib('courierKey')) aria-required="true" @endif tabindex="-1"
                                 @error('courierKey') aria-invalid="true" aria-describedby="galat-courierKey" @enderror>
                                @foreach ($opsi as $o)
                                    <label wire:key="kurir-{{ $o->key() }}" class="flex items-center gap-4 rounded-2xl border-2 bg-white px-4 py-3.5 cursor-pointer border-cream-900 has-[:checked]:border-primary has-[:checked]:theme-drop-shadow">
                                        <input type="radio" name="kurir" value="{{ $o->key() }}" x-model="kurir" @checked($courierKey === $o->key()) class="accent-primary size-4 shrink-0">
                                        <span class="flex-1 min-w-0">
                                            {{-- logo asli kurir (sama dengan strip kurir beranda) supaya pilihan dikenali dari logonya. Nama
                                                 tetap ditulis, jadi gambarnya dekoratif; ukuran seimbang optik (luas sama, maks 72x24) --}}
                                            @if ($logo = \App\Support\LogoKurir::untuk($o->courierCode))
                                                @php($ukuranLogo = \App\Support\LogoKurir::ukuranOptik($logo, 1100, 72, 24))
                                                <img src="{{ $logo['url'] }}" alt="" width="{{ $ukuranLogo['w'] }}" height="{{ $ukuranLogo['h'] }}" class="block mb-1.5" loading="lazy" decoding="async">
                                            @endif
                                            <span class="block font-bold">{{ $o->label() }}</span>
                                            {{-- keterangan kode mentah dari kurir ("447", "2q9") dibuang, pemisah titik hanya di antara bagian yang ada --}}
                                            @php($keteranganKurir = collect([$o->readableDescription(), $o->etd ? 'estimasi '.$o->etd : null])->filter()->implode(' · '))
                                            @if ($keteranganKurir !== '')<span class="block text-xs text-night-sky-300">{{ $keteranganKurir }}</span>@endif
                                        </span>
                                        <span class="font-bold whitespace-nowrap">{{ \App\Support\Money::rupiah($o->cost) }}</span>
                                    </label>
                                @endforeach
                            </div>
                            {{-- jadwal kirim owner 22 Okt 2026 (ShippingSchedule); estimasi kurir dihitung sejak paket diserahkan --}}
                            <p class="mt-3 text-sm">{{ \App\Support\ShippingSchedule::shortLine() }}. Estimasi di atas adalah lama perjalanan kurir sesudah paket diserahkan.</p>
                        @endif
                    </div>
                    @error('courierKey')<p id="galat-courierKey" class="text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </fieldset>

                {{-- Catatan --}}
                <fieldset class="space-y-4">
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base" x-text="cara === 'delivery' ? 5 : 3">{{ $delivery ? 5 : 3 }}</span>{{ $kolom['notes'][0] }}<x-shop.tanda :penanda="$p['notes']" class="text-base" /></legend>
                    <x-shop.label for="co-catatan" :penanda="$p['notes']" class="sr-only">Catatan untuk kami</x-shop.label>
                    <textarea id="co-catatan" rows="2" class="field" wire:model="notes" maxlength="500" placeholder="Misalnya: tolong kirim sebelum hari Jumat"
                              @error('notes') aria-invalid="true" aria-describedby="galat-notes" @enderror></textarea>
                    @error('notes')<p id="galat-notes" class="text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </fieldset>
            </div>

            {{-- Ringkasan: wire:key berganti kalau angka dari server berganti (tujuan, isi keranjang), jadi data Alpine-nya ikut segar --}}
            <aside class="lg:col-span-5 lg:sticky lg:top-8">
                <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5" wire:key="ringkasan-{{ md5(json_encode($ringkasan)) }}" x-data="{ r: @js($ringkasan) }">
                    <h2 class="heading-xs">Ringkasan pesanan</h2>
                    <ul class="space-y-3">
                        @foreach ($quote->lines as $line)
                            <li class="flex gap-3 items-center">
                                <span class="relative shrink-0 size-14 rounded-xl bg-cream-200 overflow-hidden">
                                    @if ($line->product->image_url)<img src="{{ $line->product->thumbUrl() }}" alt="" class="size-full object-cover" loading="lazy">@endif
                                    <span class="absolute -top-1 -right-1 min-w-5 h-5 px-1 rounded-full bg-primary text-white text-[0.6875rem] font-bold inline-flex items-center justify-center">{{ $line->qty }}</span>
                                </span>
                                <span class="flex-1 min-w-0 text-sm font-medium leading-snug">{{ $line->product->name }}</span>
                                <span class="text-sm font-bold whitespace-nowrap">{{ \App\Support\Money::rupiah($line->lineTotal) }}</span>
                            </li>
                        @endforeach
                    </ul>
                    <dl class="space-y-2 border-t-2 border-cream-900 pt-4 text-sm">
                        <div class="flex justify-between"><dt>Subtotal ({{ $quote->itemCount }} bungkus)</dt><dd class="font-bold">{{ \App\Support\Money::rupiah($quote->subtotal) }}</dd></div>
                        <div class="flex justify-between gap-3">
                            <dt>Ongkir <span class="text-night-sky-400" x-text="cara === 'delivery' && r.kurir[kurir] ? '(' + r.kurir[kurir].label + ', ' + r.berat + ' kg)' : ''">@if ($delivery && $dipilih)({{ $dipilih->label() }}, {{ $ringkasan['berat'] }} kg)@endif</span></dt>
                            {{-- abu night-sky-400 (5,2:1 di cream-500); night-sky-300 cuma 3,95:1, axe color-contrast --}}
                            <dd class="font-bold text-right" :class="cara === 'delivery' && ! r.kurir[kurir] && '!font-medium text-night-sky-400'"
                                x-text="cara === 'pickup' ? 'Rp0' : (r.kurir[kurir] ? $rupiah(r.kurir[kurir].biaya) : 'pilih kurir')">@if (! $delivery) Rp0 @elseif ($dipilih) {{ \App\Support\Money::rupiah($quote->shippingCost) }} @else pilih kurir @endif</dd>
                        </div>
                        @if ($quote->discount > 0)
                            <div class="flex justify-between"><dt>Potongan</dt><dd class="font-bold">-{{ \App\Support\Money::rupiah($quote->discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t-2 border-cream-900 pt-3 text-lg"><dt class="font-bold">Total</dt>
                            <dd class="font-bold" x-text="$rupiah(r.subtotal - r.potongan + (cara === 'pickup' ? 0 : (r.kurir[kurir] ? r.kurir[kurir].biaya : 0)))">{{ \App\Support\Money::rupiah($quote->total) }}</dd>
                        </div>
                    </dl>

                    <div>
                        <label class="flex items-start gap-3 text-sm cursor-pointer">
                            <input id="co-setuju" type="checkbox" wire:model="agree" class="mt-0.5 accent-primary size-4 shrink-0"
                                   @if ($wajib('agree')) aria-required="true" @endif @error('agree') aria-invalid="true" aria-describedby="galat-agree" @enderror>
                            <span>Saya sudah membaca <a href="{{ route('page.fixed', 'syarat-dan-ketentuan') }}" target="_blank" class="font-bold underline">Syarat dan Ketentuan</a>, <a href="{{ route('page.fixed', 'kebijakan-pengembalian') }}" target="_blank" class="font-bold underline">Kebijakan Pengembalian</a>, dan <a href="{{ route('page.fixed', 'kebijakan-privasi') }}" target="_blank" class="font-bold underline">Kebijakan Privasi</a>.<x-shop.tanda :penanda="$p['agree']" /></span>
                        </label>
                        @error('agree')<p id="galat-agree" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>

                    <x-shop.ringkasan-galat :kolom="$kolom" :galat="$errors" />
                    @if ($errorMessage)
                        <div class="rounded-2xl border-2 border-[#b42318] bg-white px-4 py-3 text-sm text-[#b42318] font-medium" role="alert" x-init="$el.scrollIntoView({ block: 'nearest' })">{{ $errorMessage }}</div>
                    @endif

                    {{-- selama Midtrans masih sandbox, pembayaran online tidak bisa dibayar sungguhan: pembeli diarahkan ke WhatsApp
                         (pesanan tetap tercatat, admin mencatat pembayaran manual). Hilang sendiri begitu mode production menyala. --}}
                    @unless (config('midtrans.is_production'))
                        <p class="text-sm rounded-2xl bg-accent-200 px-4 py-3">Pembayaran online sedang dalam proses aktivasi, jadi belum bisa menerima pembayaran sungguhan. Pesananmu tetap tercatat: sesudah pesanan dibuat, kirim nomor pesanannya lewat <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">WhatsApp</a> untuk membayar.</p>
                    @endunless

                    <button type="submit" class="button button-primary w-full !py-5" wire:loading.attr="disabled" wire:target="placeOrder">
                        <x-ikon name="sparkle" class="size-3" />
                        <span class="relative z-[1]" wire:loading.remove wire:target="placeOrder">Buat pesanan dan bayar</span>
                        <span class="relative z-[1]" wire:loading wire:target="placeOrder">Memproses...</span>
                        <x-ikon name="sparkle" class="size-3" />
                    </button>
                    @if (config('midtrans.is_production'))
                        <p class="text-xs text-center">Sesudah ini halaman pembayaran Midtrans terbuka: QRIS, virtual account bank, atau e-wallet. Stok kamu kami tahan sampai batas waktu bayar.</p>
                    @else
                        <p class="text-xs text-center">Sesudah ini halaman pesanan terbuka, lengkap dengan nomor pesanan dan link WhatsApp untuk membayar. Stok kamu kami tahan sampai batas waktu bayar.</p>
                    @endif
                </div>
            </aside>
        </form>
    </section>
</div>
