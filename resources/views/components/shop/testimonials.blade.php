@props(['heading' => 'Kata mereka yang sudah ngemil'])
@php
    $testimonials = \App\Models\Testimonial::query()->published()->limit(12)->get();
@endphp
{{-- Testimoni (rujukan: "Sparking joy everywhere": alas krem, kartu putih radius 24px, kutipan 22px, nama huruf besar 14px/800).
     Hanya tampil kalau pemilik sudah menerbitkan testimoni asli dari panel; bukti sosial rujukan tidak disalin. --}}
@if ($testimonials->isNotEmpty())
    <section class="bg-cream-500 py-12 lg:py-24 overflow-hidden" aria-labelledby="judul-testimoni">
        <div class="container space-y-8 lg:space-y-12">
            <h2 id="judul-testimoni" class="heading-xl text-center max-w-3xl mx-auto">{{ $heading }}</h2>
            <div class="splide -mx-3 pb-16" data-carousel="testimoni" aria-label="Testimoni pembeli">
                <div class="splide__track !overflow-visible">
                    {{-- div, bukan ul/li: Splide memberi tiap slide role="group" yang tidak sah untuk li (axe aria-allowed-role) --}}
                    <div class="splide__list">
                        @foreach ($testimonials as $t)
                            <div class="splide__slide px-3 flex">
                                <article class="bg-white rounded-3xl overflow-hidden p-6 lg:p-8 flex flex-col gap-6 w-full">
                                    @if ($t->rating)
                                        <p class="flex gap-1 text-accent" aria-label="Nilai {{ $t->rating }} dari 5">
                                            @for ($i = 1; $i <= 5; $i++)
                                                <x-ikon name="sparkle" class="size-4 {{ $i <= $t->rating ? '' : 'opacity-25' }}" />
                                            @endfor
                                        </p>
                                    @endif
                                    <blockquote class="body-lg lg:text-[1.375rem] lg:leading-[1.6] flex-1">"{{ $t->body }}"</blockquote>
                                    <footer class="flex items-center gap-3">
                                        @if ($t->photo)
                                            <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($t->photo) }}" alt="" class="size-10 rounded-full object-cover" loading="lazy">
                                        @endif
                                        <p class="text-xs lg:text-sm font-extrabold uppercase tracking-wider">
                                            {{ $t->name }}@if ($t->city), {{ $t->city }}@endif
                                            @if ($t->source)<span class="block font-medium normal-case tracking-normal text-night-sky-300">lewat {{ $t->source }}</span>@endif
                                        </p>
                                    </footer>
                                </article>
                            </div>
                        @endforeach
                    </div>
                </div>
                <div class="splide__arrows flex justify-center gap-4 absolute bottom-0 inset-x-0">
                    <button type="button" class="splide__arrow splide__arrow--prev flex justify-center items-center size-12 rounded-full theme-border bg-transparent interactive:not-disabled:bg-primary interactive:not-disabled:text-white cursor-pointer" aria-label="Sebelumnya">
                        <x-ikon name="arrow-left" class="w-[21px] h-[18px]" />
                    </button>
                    <button type="button" class="splide__arrow splide__arrow--next flex justify-center items-center size-12 rounded-full theme-border bg-accent interactive:not-disabled:bg-primary interactive:not-disabled:text-white cursor-pointer" aria-label="Berikutnya">
                        <x-ikon name="arrow-right" class="w-[21px] h-[18px]" />
                    </button>
                </div>
            </div>
        </div>
    </section>
@endif
