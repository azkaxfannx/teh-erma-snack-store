{{-- Halaman konten (tentang kami, cara pesan, pengiriman, kebijakan). Isi ditulis di panel; token kontak sudah diganti controller. --}}
@php
    $lain = collect($footerPages)->flatten(1)->reject(fn ($p) => $p['slug'] === $page->slug)->values();
    // deskripsi meta: isian panel kalau cukup panjang, kalau tidak ringkasan ditambah kalimat pembuka isi halaman
    $deskripsi = \App\Support\Seo::sentences(mb_strlen((string) $page->meta_description) >= 50
        ? [(string) $page->meta_description]
        : [(string) $page->excerpt, ...preg_split('/(?<=[.!?])\s+/u', \App\Support\Seo::plain($body), 4)]);
    $jenis = $page->slug === 'tentang-kami' ? 'AboutPage' : 'WebPage';
@endphp
<x-layouts.shop :title="$page->title" :description="$deskripsi" :canonical="$page->url()"
                :jsonld="[\App\Support\StructuredData::webPage($jenis, $page->title, $page->url(), $deskripsi)]">
    <x-shop.breadcrumb :items="[[$page->title, null]]" />

    <article class="container pb-16 lg:pb-24">
        <header class="max-w-3xl mx-auto text-center space-y-5 pb-10 lg:pb-14">
            <h1 class="heading-xl text-balance">{{ $page->title }}</h1>
            @if ($page->excerpt)
                <p class="body-lg">{{ $page->excerpt }}</p>
            @endif
            <p class="text-xs text-night-sky-300">Terakhir diperbarui {{ $page->updated_at?->translatedFormat('d F Y') }}</p>
        </header>

        <div class="max-w-3xl mx-auto rte body-md lg:body-lg">
            {!! $body !!}
        </div>

        @if ($lain->isNotEmpty())
            <nav class="max-w-3xl mx-auto mt-14 pt-8 border-t-2 border-cream-500" aria-label="Halaman lain">
                <p class="label">Halaman lain</p>
                <ul class="flex flex-wrap gap-x-6 gap-y-2 mt-3">
                    @foreach ($lain as $p)
                        {{-- sr-only "Baca juga": judul yang sama juga link di footer (anchor text kembar, Seobility 22 Okt 2026) --}}
                        <li><a href="{{ in_array($p['slug'], \App\Models\Page::FIXED_SLUGS, true) ? route('page.fixed', $p['slug']) : route('page', $p['slug']) }}" class="py-1 font-medium underline underline-offset-4 interactive:no-underline"><span class="sr-only">Baca juga: </span>{{ $p['title'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endif
    </article>
</x-layouts.shop>
