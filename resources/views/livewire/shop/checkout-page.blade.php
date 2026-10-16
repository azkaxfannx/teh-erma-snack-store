{{-- Checkout tamu satu halaman. Kiri: langkah bernomor; kanan: ringkasan yang ikut berubah saat kurir dipilih.
     Total yang tampil berasal dari OrderPricing::quote yang sama dengan tagihan Midtrans. --}}
@php
    $quote = $this->quote;
    $delivery = $fulfillment === 'delivery';
    $opsi = $this->rates['options'];
    $ratesError = $this->rates['error'];
    $dipilih = $this->selectedOption;
@endphp
<div>
    <x-shop.breadcrumb :items="[['Keranjang', route('cart.show')], ['Checkout', null]]" />

    <section class="container pb-16 lg:pb-24">
        <h1 class="heading-xl text-center pb-10 lg:pb-14">Checkout</h1>

        @if ($errorMessage)
            <div class="max-w-3xl mx-auto mb-8 rounded-2xl border-2 border-[#b42318] bg-white px-5 py-4 text-[#b42318] font-medium" role="alert">{{ $errorMessage }}</div>
        @endif

        <form wire:submit="placeOrder" class="grid lg:grid-cols-12 gap-gutter items-start" novalidate>
            <div class="lg:col-span-7 space-y-10">
                {{-- 1. Kontak --}}
                <fieldset class="space-y-4">
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">1</span>Kontak</legend>
                    <div>
                        <label for="co-nama" class="label">Nama</label>
                        <input id="co-nama" type="text" class="field" wire:model.blur="name" autocomplete="name" maxlength="100" @error('name') aria-invalid="true" aria-describedby="err-nama" @enderror>
                        @error('name')<p id="err-nama" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <div>
                            <label for="co-hp" class="label">Nomor WhatsApp</label>
                            <input id="co-hp" type="tel" class="field" wire:model.blur="phone" autocomplete="tel" inputmode="tel" placeholder="0812-3456-7890" maxlength="25" @error('phone') aria-invalid="true" aria-describedby="err-hp" @enderror>
                            @error('phone')<p id="err-hp" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@else<p class="mt-1.5 text-xs text-night-sky-300">Untuk kabar pengiriman. Juga dipakai untuk cek pesanan.</p>@enderror
                        </div>
                        <div>
                            <label for="co-email" class="label">Email <span class="normal-case font-medium tracking-normal">(opsional)</span></label>
                            <input id="co-email" type="email" class="field" wire:model.blur="email" autocomplete="email" maxlength="150" @error('email') aria-invalid="true" @enderror>
                            @error('email')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>
                    </div>
                </fieldset>

                {{-- 2. Cara terima --}}
                <fieldset class="space-y-4">
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">2</span>Cara terima</legend>
                    <div class="grid sm:grid-cols-2 gap-4">
                        <label class="flex items-start gap-3 rounded-2xl border-2 bg-white p-4 cursor-pointer has-[:checked]:border-primary has-[:checked]:theme-drop-shadow border-cream-900">
                            <input type="radio" value="delivery" wire:model.live="fulfillment" class="mt-1 accent-primary size-4">
                            <span><span class="block font-bold">Dikirim kurir</span><span class="block text-sm">Ke seluruh Indonesia, ongkir sesuai alamat.</span></span>
                        </label>
                        @if ($pickupEnabled)
                            <label class="flex items-start gap-3 rounded-2xl border-2 bg-white p-4 cursor-pointer has-[:checked]:border-primary has-[:checked]:theme-drop-shadow border-cream-900">
                                <input type="radio" value="pickup" wire:model.live="fulfillment" class="mt-1 accent-primary size-4">
                                <span><span class="block font-bold">Ambil sendiri</span><span class="block text-sm">Di {{ $store['address'] }}. Ongkir nol.</span></span>
                            </label>
                        @endif
                    </div>
                </fieldset>

                @if ($delivery)
                    {{-- 3. Alamat --}}
                    <fieldset class="space-y-4">
                        <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">3</span>Alamat kirim</legend>

                        @if ($destinationId)
                            <div class="flex items-start justify-between gap-4 rounded-2xl bg-white border-2 border-primary p-4">
                                <div>
                                    <p class="label !mb-1">Kelurahan dan kecamatan</p>
                                    <p class="font-bold">{{ $destinationLabel }}</p>
                                </div>
                                <button type="button" class="text-sm font-medium underline underline-offset-4 shrink-0" wire:click="clearDestination">Ganti</button>
                            </div>
                        @else
                            <div>
                                <label for="co-tujuan" class="label">Cari kelurahan, kecamatan, atau kode pos</label>
                                <div class="flex gap-3">
                                    <input id="co-tujuan" type="search" class="field" wire:model="destinationQuery" wire:keydown.enter.prevent="searchDestination" placeholder="Contoh: Tambakreja atau 53213" maxlength="60"
                                           @error('destinationQuery') aria-invalid="true" @enderror @error('destinationId') aria-invalid="true" @enderror>
                                    <button type="button" class="button button-primary-solid !py-3 !px-5 !text-sm shrink-0" wire:click="searchDestination" wire:loading.attr="disabled" wire:target="searchDestination">
                                        <span wire:loading.remove wire:target="searchDestination">Cari</span>
                                        <span wire:loading wire:target="searchDestination">Mencari...</span>
                                    </button>
                                </div>
                                @error('destinationQuery')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                @error('destinationId')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                            </div>
                            @if ($searched)
                                @if ($destinations === [])
                                    <p class="text-sm rounded-2xl bg-cream-500 px-4 py-3">Alamat tidak ketemu. Coba nama kecamatan saja, atau kode pos. Masih tidak ketemu? <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Pesan lewat WhatsApp</a>.</p>
                                @else
                                    <ul class="rounded-2xl bg-white border-2 border-cream-900 divide-y divide-cream-500 max-h-80 overflow-y-auto" aria-label="Hasil pencarian alamat">
                                        @foreach ($destinations as $d)
                                            <li>
                                                <button type="button" class="w-full text-left px-4 py-3 text-sm interactive:bg-cream-200" wire:click="chooseDestination({{ $d['id'] }})">{{ $d['label'] }}</button>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif
                            @endif
                        @endif

                        <div>
                            <label for="co-alamat" class="label">Alamat lengkap</label>
                            <textarea id="co-alamat" rows="3" class="field" wire:model.blur="addressLine" maxlength="500" placeholder="Nama jalan, nomor rumah, RT/RW, patokan" @error('addressLine') aria-invalid="true" @enderror></textarea>
                            @error('addressLine')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        </div>

                        <label class="flex items-center gap-3 text-sm font-medium cursor-pointer">
                            <input type="checkbox" wire:model.live="differentRecipient" class="accent-primary size-4">
                            Penerimanya orang lain (kirim sebagai hadiah)
                        </label>
                        @if ($differentRecipient)
                            <div class="grid sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="co-penerima" class="label">Nama penerima</label>
                                    <input id="co-penerima" type="text" class="field" wire:model.blur="recipientName" maxlength="100" @error('recipientName') aria-invalid="true" @enderror>
                                    @error('recipientName')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                </div>
                                <div>
                                    <label for="co-hp-penerima" class="label">Nomor penerima</label>
                                    <input id="co-hp-penerima" type="tel" class="field" wire:model.blur="recipientPhone" inputmode="tel" maxlength="25" @error('recipientPhone') aria-invalid="true" @enderror>
                                    @error('recipientPhone')<p class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                                </div>
                            </div>
                        @endif
                    </fieldset>

                    {{-- 4. Kurir --}}
                    <fieldset class="space-y-4">
                        <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">4</span>Kurir</legend>
                        @if (! $destinationId)
                            <p class="text-sm rounded-2xl bg-cream-500 px-4 py-3">Pilih kelurahan atau kecamatan dulu, nanti pilihan kurir dan ongkirnya muncul di sini.</p>
                        @elseif ($ratesError)
                            <p class="text-sm rounded-2xl bg-accent-200 px-4 py-3" role="alert">{{ $ratesError }} <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Chat WhatsApp</a></p>
                        @else
                            <div class="space-y-3" role="radiogroup" aria-label="Pilihan kurir">
                                @foreach ($opsi as $o)
                                    <label wire:key="kurir-{{ $o->key() }}" class="flex items-center gap-4 rounded-2xl border-2 bg-white px-4 py-3.5 cursor-pointer border-cream-900 has-[:checked]:border-primary has-[:checked]:theme-drop-shadow">
                                        <input type="radio" value="{{ $o->key() }}" wire:model.live="courierKey" class="accent-primary size-4 shrink-0">
                                        <span class="flex-1 min-w-0">
                                            <span class="block font-bold">{{ $o->label() }}</span>
                                            <span class="block text-xs text-night-sky-300">{{ $o->description }}@if ($o->etd) &middot; estimasi {{ $o->etd }}@endif</span>
                                        </span>
                                        <span class="font-bold whitespace-nowrap">{{ \App\Support\Money::rupiah($o->cost) }}</span>
                                    </label>
                                @endforeach
                            </div>
                            @error('courierKey')<p class="text-sm text-[#b42318]">{{ $message }}</p>@enderror
                        @endif
                    </fieldset>
                @endif

                {{-- Catatan --}}
                <fieldset class="space-y-4">
                    <legend class="heading-sm flex items-center gap-3 pb-2"><span class="size-9 rounded-full bg-accent theme-border inline-flex items-center justify-center text-base">{{ $delivery ? 5 : 3 }}</span>Catatan</legend>
                    <label for="co-catatan" class="sr-only">Catatan untuk kami</label>
                    <textarea id="co-catatan" rows="2" class="field" wire:model.blur="notes" maxlength="500" placeholder="Opsional, misalnya: tolong kirim sebelum hari Jumat"></textarea>
                    @error('notes')<p class="text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </fieldset>
            </div>

            {{-- Ringkasan --}}
            <aside class="lg:col-span-5 lg:sticky lg:top-8">
                <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5">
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
                        <div class="flex justify-between">
                            <dt>Ongkir @if ($delivery && $dipilih)<span class="text-night-sky-300">({{ $dipilih->label() }}, {{ number_format($quote->weightGram / 1000, 1, ',', '.') }} kg)</span>@endif</dt>
                            <dd class="font-bold">
                                @if (! $delivery) Rp0 @elseif ($dipilih) {{ \App\Support\Money::rupiah($quote->shippingCost) }} @else <span class="font-medium text-night-sky-300">pilih kurir</span> @endif
                            </dd>
                        </div>
                        @if ($quote->discount > 0)
                            <div class="flex justify-between"><dt>Potongan</dt><dd class="font-bold">-{{ \App\Support\Money::rupiah($quote->discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between border-t-2 border-cream-900 pt-3 text-lg"><dt class="font-bold">Total</dt><dd class="font-bold">{{ \App\Support\Money::rupiah($quote->total) }}</dd></div>
                    </dl>

                    <label class="flex items-start gap-3 text-sm cursor-pointer">
                        <input type="checkbox" wire:model="agree" class="mt-0.5 accent-primary size-4 shrink-0" @error('agree') aria-invalid="true" @enderror>
                        <span>Saya sudah membaca <a href="{{ route('page.fixed', 'syarat-dan-ketentuan') }}" target="_blank" class="font-bold underline">Syarat dan Ketentuan</a>, <a href="{{ route('page.fixed', 'kebijakan-pengembalian') }}" target="_blank" class="font-bold underline">Kebijakan Pengembalian</a>, dan <a href="{{ route('page.fixed', 'kebijakan-privasi') }}" target="_blank" class="font-bold underline">Kebijakan Privasi</a>.</span>
                    </label>
                    @error('agree')<p class="text-sm text-[#b42318]">{{ $message }}</p>@enderror

                    <button type="submit" class="button button-primary w-full !py-5" wire:loading.attr="disabled" wire:target="placeOrder">
                        <x-ikon name="sparkle" class="size-3" />
                        <span class="relative z-[1]" wire:loading.remove wire:target="placeOrder">Buat pesanan dan bayar</span>
                        <span class="relative z-[1]" wire:loading wire:target="placeOrder">Memproses...</span>
                        <x-ikon name="sparkle" class="size-3" />
                    </button>
                    <p class="text-xs text-center">Sesudah ini halaman pembayaran Midtrans terbuka: QRIS, virtual account bank, atau e-wallet. Stok kamu kami tahan sampai batas waktu bayar.</p>
                </div>
            </aside>
        </form>
    </section>
</div>
