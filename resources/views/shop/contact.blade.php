{{-- Kontak: semua data dari Pengaturan toko, jadi selalu sama dengan yang tercetak di halaman kebijakan dan footer. --}}
@php
    use App\Support\Settings;
    $maps = Settings::get('store.maps_url');
    $legal = Settings::get('store.legal_name');
    $nib = Settings::get('store.nib');
    $pickup = (bool) Settings::get('shipping.pickup_enabled', true);
    $sosial = ['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'shopee' => 'Shopee', 'tokopedia' => 'Tokopedia'];
    $kota = \App\Support\Seo::city();
    $judulPenuh = \App\Support\Seo::pickTitle('Kontak '.$store['name'].' di '.$kota.': WhatsApp dan alamat', 'Kontak '.$store['name'].' di '.$kota, 'Kontak | '.$store['name']);
    $deskripsi = \App\Support\Seo::sentences([
        'Hubungi '.$store['name'].' lewat WhatsApp '.$store['waDisplay'].($store['email'] ? ' atau email '.$store['email'] : '').'.',
        'Alamat: '.$store['address'].'.',
        $pickup ? 'Pembeli di '.$kota.' bisa ambil sendiri tanpa ongkir.' : null,
    ]);
@endphp
<x-layouts.shop :full-title="$judulPenuh" judul-app="Kontak" :description="$deskripsi"
                :jsonld="[\App\Support\StructuredData::webPage('ContactPage', 'Kontak '.$store['name'], route('contact'), $deskripsi)]">
    <x-shop.breadcrumb :items="[['Kontak', null]]" />

    <section class="container pb-16 lg:pb-24">
        <div class="max-w-4xl mx-auto space-y-10">
            <div class="text-center space-y-4">
                <h1 class="heading-xl">Hubungi kami</h1>
                {{-- "hubungi" = kata H1, wajib muncul juga di isi (Seobility 22 Okt 2026) --}}
                <p class="body-lg">Paling cepat, hubungi kami lewat WhatsApp. Kirim nomor pesanan kalau tanya soal pesanan.</p>
            </div>

            <div class="grid md:grid-cols-2 gap-gutter">
                <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 space-y-5">
                    <div>
                        <p class="label !mb-1">WhatsApp</p>
                        <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="text-2xl font-bold underline underline-offset-4 interactive:no-underline">{{ $store['waDisplay'] }}</a>
                    </div>
                    @if ($store['email'])
                        <div>
                            <p class="label !mb-1">Email</p>
                            <a href="mailto:{{ $store['email'] }}" class="font-bold underline underline-offset-4 interactive:no-underline break-all">{{ $store['email'] }}</a>
                        </div>
                    @endif
                    @if ($store['hours'])
                        <div>
                            <p class="label !mb-1">Jam buka</p>
                            <p>{{ $store['hours'] }}</p>
                        </div>
                    @endif
                    @if (count($store['social']))
                        <div>
                            <p class="label !mb-1">Media sosial</p>
                            <ul class="flex flex-wrap gap-x-4 gap-y-1">
                                @foreach ($store['social'] as $kunci => $url)
                                    {{-- inline-block py-1: area tekan 20 jadi 28 px (WCAG 2.5.8; audit 22 Okt 2026 sesudah akun sosial diisi) --}}
                                    <li><a href="{{ $url }}" target="_blank" rel="noopener" class="inline-block py-1 font-medium underline underline-offset-4">{{ $sosial[$kunci] ?? ucfirst($kunci) }}</a></li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>

                <div class="rounded-3xl bg-white theme-border p-6 lg:p-8 space-y-5">
                    <div>
                        <p class="label !mb-1">Alamat toko</p>
                        <p class="font-medium">{{ $store['address'] }}</p>
                        @if ($maps)
                            <a href="{{ $maps }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 mt-2 font-bold underline underline-offset-4"><x-ikon name="map-pin" class="size-4" />Buka di Google Maps</a>
                        @endif
                    </div>
                    @if ($pickup)
                        <div>
                            <p class="label !mb-1">Ambil sendiri</p>
                            {{-- jam buka 24 jam berlaku juga untuk ambil sendiri, dengan konfirmasi WhatsApp dulu (owner 22 Okt 2026) --}}
                            <p>Pilih "Ambil sendiri" saat checkout, ongkirnya nol. Sesudah pesanan berstatus dikemas, konfirmasi waktu ambil lewat WhatsApp dulu, lalu tunjukkan nomor pesananmu saat datang.</p>
                        </div>
                    @endif
                    @if ($legal || $nib)
                        <div>
                            <p class="label !mb-1">Usaha</p>
                            @if ($legal)<p>{{ $legal }}</p>@endif
                            @if ($nib)<p>NIB {{ $nib }}</p>@endif
                        </div>
                    @endif
                </div>
            </div>

            <div class="text-center">
                <a href="{{ route('faq') }}" class="button-text-large">
                    <span class="relative z-[1]">Lihat pertanyaan yang sering ditanya</span>
                    <x-wave-underline :width="190" />
                </a>
            </div>
        </div>
    </section>
</x-layouts.shop>
