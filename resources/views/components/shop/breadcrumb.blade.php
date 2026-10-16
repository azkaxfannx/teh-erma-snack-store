@props(['items' => []])
{{-- Remah roti (rujukan: "Home / Organic, Healthy Snacks", 12px/500, pita 88px dengan padding 44/28). $items = [[label, url|null], ...]
     BreadcrumbList JSON-LD dirakit dari item yang SAMA, jadi data terstruktur tidak bisa menyimpang dari yang tampil.
     Dikirim lewat stack 'jsonld' ke <head> layout, yang tidak mencetaknya di halaman noindex. --}}
<nav aria-label="Remah roti" class="container pt-11 pb-7">
    <ol class="flex flex-wrap justify-center items-center gap-x-2 gap-y-1 text-xs font-medium leading-4">
        <li><a href="{{ route('home') }}" class="interactive:underline">Beranda</a></li>
        @foreach ($items as [$label, $url])
            <li aria-hidden="true">/</li>
            <li>
                @if ($url)
                    <a href="{{ $url }}" class="interactive:underline">{{ $label }}</a>
                @else
                    <span aria-current="page">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@push('jsonld')
    <script type="application/ld+json">{!! \App\Support\StructuredData::encode(\App\Support\StructuredData::breadcrumb($items)) !!}</script>
@endpush
