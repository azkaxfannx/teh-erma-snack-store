{{--
    Aplikasi HP (App\Filament\Pages\AplikasiHp). Hanya komponen Filament plus style inline: panel memakai CSS Filament
    yang sudah dikompilasi, jadi kelas utility Tailwind bebas di view ini tidak dijamin ada.
--}}
<x-filament-panels::page>
    <p style="max-width: 48rem">
        Tiga app Android Teh Erma. Isi layarnya sama dengan website, jadi perubahan produk, harga, dan pengaturan langsung
        sampai ke app tanpa update. Update app (jarang) muncul sendiri di dalam app.
    </p>

    <div style="display: grid; gap: 1.5rem">
        @foreach ($this->daftar() as $app)
            <x-filament::section :heading="$app['nama']" :description="$app['untuk']" icon="heroicon-o-device-phone-mobile">
                @if ($app['manifes'])
                    <div style="display: grid; gap: 1rem">
                        <p>
                            Versi <strong>{{ $app['manifes']['namaVersi'] ?? '' }}</strong>
                            &middot; {{ number_format(((int) ($app['manifes']['ukuranBita'] ?? 0)) / 1048576, 1, ',', '.') }} MB
                            @if ($app['terbit'])
                                &middot; terbit {{ $app['terbit']->translatedFormat('d M Y, H.i') }}
                            @endif
                        </p>
                        <div style="display: flex; flex-wrap: wrap; gap: .75rem; align-items: center">
                            <x-filament::button tag="a" :href="$app['link']" icon="heroicon-o-arrow-down-tray">
                                Download APK
                            </x-filament::button>
                            {{-- label tombol = hasil salin yang sebenarnya; gagal = link tetap terbaca di kolom di bawahnya --}}
                            <div x-data="{ kabar: '' }">
                                <x-filament::button color="gray" icon="heroicon-o-clipboard-document"
                                    x-on:click="navigator.clipboard.writeText(@js($app['link'])).then(() => kabar = 'Link tersalin', () => kabar = 'Belum tersalin, salin dari kolom di bawah').finally(() => setTimeout(() => kabar = '', 3000))">
                                    <span x-text="kabar || 'Salin link'" aria-live="polite">Salin link</span>
                                </x-filament::button>
                            </div>
                        </div>
                        <p style="word-break: break-all"><span style="opacity: .75">Link untuk dibagikan:</span> {{ $app['link'] }}</p>
                    </div>
                @else
                    <x-filament::badge color="gray">Belum diterbitkan</x-filament::badge>
                @endif
            </x-filament::section>
        @endforeach

        <x-filament::section heading="Cara pasang di HP Android" icon="heroicon-o-information-circle">
            <ol style="list-style: decimal; padding-left: 1.25rem; display: grid; gap: .5rem">
                <li>Buka link download app di HP (kirim ke WhatsApp sendiri lalu ketuk linknya).</li>
                <li>Kalau HP bertanya, izinkan browser atau WhatsApp untuk <strong>Instal aplikasi tidak dikenal</strong>.</li>
                <li>Ketuk file APK yang selesai di-download, lalu <strong>Instal</strong>.</li>
                <li>Buka app, lalu login seperti di website (app belanja tidak perlu login).</li>
            </ol>
        </x-filament::section>
    </div>
</x-filament-panels::page>
