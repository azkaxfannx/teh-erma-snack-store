{{-- Cek pesanan tanpa akun: nomor pesanan + nomor WhatsApp yang dipakai saat memesan. --}}
<x-layouts.shop title="Cek pesanan" description="Cek status pesanan Teh Erma Snack pakai nomor pesanan dan nomor WhatsApp." :noindex="true">
    <x-shop.breadcrumb :items="[['Cek pesanan', null]]" />

    <section class="container pb-16 lg:pb-24">
        <div class="max-w-xl mx-auto space-y-8">
            <div class="text-center space-y-4">
                <h1 class="heading-xl">Cek pesanan</h1>
                <p class="body-lg">Masukkan nomor pesanan (contoh TES-261016-0001) dan nomor WhatsApp yang kamu pakai saat memesan.</p>
            </div>

            <form method="post" action="{{ route('order.lookup.submit') }}" class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5" novalidate>
                @csrf
                <div>
                    <label for="cek-kode" class="label">Nomor pesanan</label>
                    <input id="cek-kode" name="code" type="text" value="{{ old('code') }}" class="field uppercase" autocomplete="off" maxlength="30" required
                           @error('code') aria-invalid="true" aria-describedby="err-kode" @enderror>
                    @error('code')<p id="err-kode" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="cek-hp" class="label">Nomor WhatsApp</label>
                    <input id="cek-hp" name="phone" type="tel" value="{{ old('phone') }}" class="field" inputmode="tel" autocomplete="tel" placeholder="0812-3456-7890" maxlength="25" required
                           @error('phone') aria-invalid="true" aria-describedby="err-hp" @enderror>
                    @error('phone')<p id="err-hp" class="mt-1.5 text-sm text-[#b42318]">{{ $message }}</p>@enderror
                </div>
                <button type="submit" class="button button-primary w-full"><x-ikon name="sparkle" class="size-3" /><span class="relative z-[1]">Cek status</span><x-ikon name="sparkle" class="size-3" /></button>
            </form>

            <p class="text-center body-sm">Lupa nomor pesanan? <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="font-bold underline">Tanya lewat WhatsApp</a>, sebutkan nama dan tanggal pesan.</p>
        </div>
    </section>
</x-layouts.shop>
