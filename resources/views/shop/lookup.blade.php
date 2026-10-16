{{-- Cek pesanan tanpa akun: nomor pesanan + nomor WhatsApp yang dipakai saat memesan. --}}
<x-layouts.shop title="Cek pesanan" description="Cek status pesanan Teh Erma Snack pakai nomor pesanan dan nomor WhatsApp." :noindex="true">
    <x-shop.breadcrumb :items="[['Cek pesanan', null]]" />

    <section class="container pb-16 lg:pb-24">
        <div class="max-w-xl mx-auto space-y-8">
            <div class="text-center space-y-4">
                <h1 class="heading-xl">Cek pesanan</h1>
                <p class="body-lg">Masukkan nomor pesanan (contoh TES-261016-0001) dan nomor WhatsApp yang kamu pakai saat memesan.</p>
            </div>

            {{-- penanda dari OrderStatusController::lookupRules() (heuristic STANDAR U) --}}
            <form method="post" action="{{ route('order.lookup.submit') }}" class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5" novalidate
                  x-data x-on:input="bersihkanGalat($event.target)">
                @csrf
                <x-shop.keterangan-wajib />
                <div>
                    <x-shop.label :for="$kolom['code'][1]" :penanda="$penanda['code']">{{ $kolom['code'][0] }}</x-shop.label>
                    <input id="{{ $kolom['code'][1] }}" name="code" type="text" value="{{ old('code') }}" class="field uppercase" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="30"
                           @if ($penanda['code'] === 'wajib') required aria-required="true" @endif @error('code') aria-invalid="true" aria-describedby="galat-code" @enderror>
                    @error('code')<p id="galat-code" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <x-shop.label :for="$kolom['phone'][1]" :penanda="$penanda['phone']">{{ $kolom['phone'][0] }}</x-shop.label>
                    <input id="{{ $kolom['phone'][1] }}" name="phone" type="tel" value="{{ old('phone') }}" class="field" inputmode="tel" autocomplete="tel" placeholder="0812-3456-7890" maxlength="25"
                           @if ($penanda['phone'] === 'wajib') required aria-required="true" @endif @error('phone') aria-invalid="true" aria-describedby="galat-phone" @enderror>
                    @error('phone')<p id="galat-phone" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </div>
                <x-shop.ringkasan-galat :kolom="$kolom" :galat="$errors" />
                <button type="submit" class="button button-primary w-full"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Cek status</span><x-ikon name="sparkle" class="size-3" /></button>
            </form>

            <p class="text-center body-sm">Lupa nomor pesanan? <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Tanya lewat WhatsApp</a>, sebutkan nama dan tanggal pesan.</p>
        </div>
    </section>
</x-layouts.shop>
