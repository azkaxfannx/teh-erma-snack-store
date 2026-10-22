@props(['product', 'available' => null, 'allowNegative' => false, 'headingTag' => 'h3'])
@php
    /** @var \App\Models\Product $product */
    $color = \App\Support\CategoryColor::for($product->category?->slug);
    $gallery = $product->gallery ?? [];
    $hoverImage = $gallery[0] ?? null;
    $soldOut = ! $allowNegative && $available !== null && $available <= 0;
    $lowStock = ! $allowNegative && $available !== null && $available > 0 && $available <= $product->min_stock;
    // kartu tampil sekitar 46vw di HP (2 kolom) dan 30vw di desktop (3 kolom): varian 600 px cukup untuk sebagian besar layar
    $ukuran = '(min-width: 1024px) 30vw, 46vw';
    $srcset = $product->imageSrcset();
    $srcsetHover = $hoverImage ? $product->imageSrcset($hoverImage) : null;
@endphp
{{-- Kartu koleksi (rujukan: kartu grid lesserevil.com/collections, aspek 1/1.18, gambar kedua muncul saat hover).
     Tambahan toko: harga (wajib tampil, PP 80/2019 Pasal 13) dan tombol tambah ke keranjang. --}}
<div {{ $attributes->merge(['class' => 'space-y-3 text-center flex flex-col']) }}>
    <figure>
        <a href="{{ route('products.show', $product) }}" class="group block relative bg-cream-900 aspect-[1/1.18] rounded-2xl overflow-hidden z-0">
            @if ($product->image_url)
                {{-- alt mendeskripsikan foto, bukan sekadar nama: link foto dan link judul menuju produk yang sama, jadi
                     alt = nama membuat anchor text kembar di tiap kartu (Seobility 22 Okt 2026) --}}
                <img src="{{ $product->thumbUrl() }}" @if ($srcset) srcset="{{ $srcset }}" sizes="{{ $ukuran }}" @endif alt="{{ $product->name }}, kemasan kantong zip" width="1200" height="1200" loading="lazy" decoding="async"
                     class="block size-full object-cover object-center relative z-0 rounded-2xl">
            @endif
            @if ($hoverImage)
                {{-- foto kedua saat hover: alt untuk perayap, aria-hidden supaya nama link tetap satu (dari foto pertama) --}}
                <img src="{{ $product->thumbUrl($hoverImage) }}" @if ($srcsetHover) srcset="{{ $srcsetHover }}" sizes="{{ $ukuran }}" @endif alt="{{ $product->name }}, foto kedua" aria-hidden="true" loading="lazy"
                     class="block absolute inset-0 z-10 size-full rounded-2xl object-cover object-center opacity-0 scale-90 transition-all duration-250 group-interactive:opacity-100 group-interactive:scale-100">
            @endif
            @if ($soldOut)
                <span class="absolute top-3 left-3 z-20 tag tag-putih rounded-full px-3 min-h-[1.625rem] inline-flex items-center text-[0.625rem]">Habis</span>
            @elseif ($lowStock)
                <span class="absolute top-3 left-3 z-20 tag tag-putih rounded-full px-3 min-h-[1.625rem] inline-flex items-center text-[0.625rem]">Sisa {{ $available }}</span>
            @endif
        </a>
    </figure>
    <{{ $headingTag }} class="mt-4 heading-xs font-bold">
        {{-- py-0.5 pada link inline: area tekan 23 jadi 27 px (WCAG 2.5.8, Bentuk 83) tanpa mengubah tinggi baris --}}
        <a href="{{ route('products.show', $product) }}" class="py-0.5 interactive:underline">{{ $product->name }}</a>
    </{{ $headingTag }}>
    <div class="body-lg font-bold">{{ \App\Support\Money::rupiah($product->price) }}</div>
    @if ($product->category)
        <div class="flex justify-center gap-2">
            <span class="tag {{ $color['tag'] }} inline-flex items-center justify-center align-middle leading-none min-h-[1.375rem] sm:min-h-[1.625rem] px-3 lg:px-[0.88rem] rounded-full text-[0.5625rem] lg:text-[0.625rem] font-semibold">{{ $product->category->name }}</span>
        </div>
    @endif
    {{-- tambah ke keranjang langsung di browser (laci terbuka seketika), form biasa jadi cadangan tanpa JavaScript --}}
    <form action="{{ route('cart.add') }}" method="post" class="pt-2 mt-auto"
          x-data x-on:submit.prevent="$store.keranjang.tambah({{ \Illuminate\Support\Js::from(\App\Support\Cart::itemData($product, $available)) }}, 1)">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        {{-- kolom kartu di HP cuma 128 sampai 163 px, tombol bawaan 170 px (luber 42 px dan halaman tergeser mendatar
             di 320, terukur 16 Okt 2026): di bawah sm padding dan jaraknya dirapatkan (150 px dengan ikon), dan di bawah
             375 px, tempat kolomnya kurang dari 152 px, ikonnya disembunyikan --}}
        <button type="submit" class="button button-white button-sm max-w-full max-sm:!px-3 max-sm:!gap-2 max-[374px]:[&>svg]:hidden" @disabled($soldOut)>
            <x-ikon name="plus" class="size-4 shrink-0" /><span class="whitespace-nowrap">{{ $soldOut ? 'Stok habis' : 'Keranjang' }}</span>
        </button>
    </form>
</div>
