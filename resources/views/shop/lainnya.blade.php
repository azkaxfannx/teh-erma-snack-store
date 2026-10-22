{{--
    Lainnya: semua tautan info toko dalam satu daftar, tujuan tab Lainnya di app belanja Android (isi dari daftar layar app,
    stitch/PROMPTS-APP.md A11, tanpa baris akun karena pembeli belum punya login). Daftar kebijakan dibaca dari halaman CMS
    yang sama dengan footer ($footerPages['legal']), jadi keduanya tidak bisa berbeda.
--}}
@php
    $grup = [
        'Pesanan' => [
            ['Pesanan saya', route('orders.mine'), 'receipt'],
            ['Cek pesanan dan nomor resi', route('order.lookup'), 'search'],
        ],
        'Belanja' => [
            ['Semua camilan', route('products.index'), 'bag'],
            ['Cara pesan', route('page.fixed', 'cara-pesan'), 'info'],
            ['Pengiriman', route('page.fixed', 'pengiriman'), 'truck'],
            ['FAQ', route('faq'), 'info'],
        ],
        'Tentang toko' => [
            ['Tentang kami', route('page.fixed', 'tentang-kami'), 'store'],
            ['Jadi reseller', route('reseller'), 'users'],
            ['Kontak', route('contact'), 'mail'],
        ],
        'Kebijakan' => collect($footerPages['legal'] ?? [])->map(fn (array $p): array => [
            $p['title'],
            in_array($p['slug'], \App\Models\Page::FIXED_SLUGS, true) ? route('page.fixed', $p['slug']) : route('page', $p['slug']),
            'info',
        ])->all(),
    ];
@endphp
<x-layouts.shop title="Lainnya" description="Info toko, bantuan, dan kebijakan Teh Erma Snack." :noindex="true">
    <x-shop.breadcrumb :items="[['Lainnya', null]]" />

    <section class="container pb-16 lg:pb-24">
        <div class="max-w-2xl mx-auto space-y-8">
            <div class="text-center space-y-4">
                <h1 class="heading-xl">Lainnya</h1>
                <p class="body-lg">Info toko, bantuan, dan kebijakan.</p>
            </div>

            <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="button button-white w-full">
                <x-ikon name="whatsapp" class="size-5" /><span class="relative z-[1]">Bantuan lewat WhatsApp</span>
            </a>

            @foreach ($grup as $judul => $baris)
                @continue(empty($baris))
                <section class="space-y-3" aria-labelledby="lainnya-{{ \Illuminate\Support\Str::slug($judul) }}">
                    <h2 id="lainnya-{{ \Illuminate\Support\Str::slug($judul) }}" class="label">{{ $judul }}</h2>
                    <ul class="rounded-3xl bg-white theme-border divide-y-2 divide-cream-500 overflow-hidden" role="list">
                        @foreach ($baris as [$label, $url, $ikon])
                            <li>
                                <a href="{{ $url }}" class="flex min-h-14 items-center gap-4 px-4 py-2 font-medium transition-colors interactive:bg-primary-soft">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-primary-soft" aria-hidden="true"><x-ikon :name="$ikon" class="size-5" /></span>
                                    <span class="flex-1">{{ $label }}</span>
                                    <x-ikon name="chevron-right" class="size-4 shrink-0" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach

            @php $sosial = array_filter(['instagram' => 'Instagram', 'tiktok' => 'TikTok', 'facebook' => 'Facebook', 'shopee' => 'Shopee'], fn ($label, $key) => ! empty($store['social'][$key]), ARRAY_FILTER_USE_BOTH); @endphp
            @if ($sosial)
                <section class="space-y-3" aria-labelledby="lainnya-ikuti">
                    <h2 id="lainnya-ikuti" class="label">Ikuti kami</h2>
                    <ul class="flex flex-wrap gap-3" role="list">
                        @foreach ($sosial as $key => $label)
                            <li>
                                <a href="{{ $store['social'][$key] }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center gap-2 rounded-full border-2 border-primary bg-white px-4 font-medium transition-colors interactive:bg-primary-soft">
                                    <x-ikon :name="$key" class="size-5" />{{ $label }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif

            <p class="text-center text-sm">
                {{ $store['name'] }} &middot; {{ $store['address'] }}
                @if ($app)
                    <br>App {{ $store['name'] }} versi {{ $app['versi'] }}
                @endif
            </p>
        </div>
    </section>
</x-layouts.shop>
