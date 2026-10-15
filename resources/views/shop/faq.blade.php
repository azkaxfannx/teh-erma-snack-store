{{-- FAQ: accordion bergaris seperti accordion produk rujukan, dikelompokkan, plus data terstruktur FAQPage. --}}
@php
    $kelompok = $faqs->groupBy(fn ($f) => $f->group ?: 'Umum');
@endphp
<x-layouts.shop title="Pertanyaan yang sering ditanya" description="Jawaban soal pesan, bayar, kirim, dan reseller Teh Erma Snack.">
    <x-slot:head>
        <script type="application/ld+json">{!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => $faqs->map(fn ($f) => [
                '@type' => 'Question',
                'name' => $f->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f->answer)],
            ])->values(),
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    </x-slot:head>

    <x-shop.breadcrumb :items="[['FAQ', null]]" />

    <section class="container pb-16 lg:pb-24">
        <div class="max-w-3xl mx-auto space-y-12">
            <div class="text-center space-y-4">
                <h1 class="heading-xl text-balance">Pertanyaan yang sering ditanya</h1>
                <p class="body-lg">Belum ketemu jawabannya? Chat kami lewat WhatsApp, kami balas di jam kerja.</p>
            </div>

            @foreach ($kelompok as $nama => $isi)
                <div class="space-y-3" x-data="{ buka: null }">
                    @if ($kelompok->count() > 1)
                        <h2 class="heading-xs">{{ $nama }}</h2>
                    @endif
                    <div class="divide-y divide-primary/20 border-y border-primary/20">
                        @foreach ($isi as $faq)
                            <div>
                                <h3>
                                    <button type="button" class="w-full flex items-center justify-between gap-4 py-5 text-left text-base lg:text-lg font-bold"
                                            x-on:click="buka = buka === {{ $faq->id }} ? null : {{ $faq->id }}"
                                            x-bind:aria-expanded="buka === {{ $faq->id }}" aria-controls="faq-{{ $faq->id }}">
                                        <span>{{ $faq->question }}</span>
                                        <x-ikon name="plus" class="size-4 shrink-0 transition-transform duration-200" x-bind:class="buka === {{ $faq->id }} && 'rotate-45'" />
                                    </button>
                                </h3>
                                <div id="faq-{{ $faq->id }}" class="rte body-md pb-6 pr-8" x-show="buka === {{ $faq->id }}" x-collapse x-cloak>
                                    {!! $faq->answer !!}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endforeach

            <div class="rounded-3xl bg-cream-500 p-6 lg:p-8 text-center space-y-4">
                <p class="heading-xs">Masih ada pertanyaan?</p>
                <a href="{{ $store['waLink'] }}" target="_blank" rel="noopener" class="button button-white"><x-ikon name="whatsapp" class="size-5" /><span class="relative z-[1]">Chat WhatsApp {{ $store['waDisplay'] }}</span></a>
            </div>
        </div>
    </section>
</x-layouts.shop>
