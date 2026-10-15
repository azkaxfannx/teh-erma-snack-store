@props(['product', 'available' => null, 'allowNegative' => false, 'headingTag' => 'h3'])
@php
    /** @var \App\Models\Product $product */
    $color = \App\Support\CategoryColor::for($product->category?->slug);
    $gallery = $product->gallery ?? [];
    $hoverImage = $gallery[0] ?? null;
    $soldOut = ! $allowNegative && $available !== null && $available <= 0;
    $lowStock = ! $allowNegative && $available !== null && $available > 0 && $available <= $product->min_stock;
@endphp
{{-- Kartu koleksi (rujukan: kartu grid lesserevil.com/collections, aspek 1/1.18, gambar kedua muncul saat hover).
     Tambahan toko: harga (wajib tampil, PP 80/2019 Pasal 13) dan tombol tambah ke keranjang. --}}
<div {{ $attributes->merge(['class' => 'space-y-3 text-center flex flex-col']) }}>
    <figure>
        <a href="{{ route('products.show', $product) }}" class="group block relative bg-cream-900 aspect-[1/1.18] rounded-2xl overflow-hidden z-0">
            @if ($product->image_url)
                <img src="{{ $product->image_url }}" alt="{{ $product->name }}" width="1200" height="1200" loading="lazy" decoding="async"
                     class="block size-full object-cover object-center relative z-0 rounded-2xl">
            @endif
            @if ($hoverImage)
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($hoverImage) }}" alt="" role="presentation" loading="lazy"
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
        <a href="{{ route('products.show', $product) }}" class="interactive:underline">{{ $product->name }}</a>
    </{{ $headingTag }}>
    <div class="body-lg font-bold">{{ \App\Support\Money::rupiah($product->price) }}</div>
    @if ($product->category)
        <div class="flex justify-center gap-2">
            <span class="tag {{ $color['tag'] }} inline-flex items-center justify-center align-middle leading-none min-h-[1.375rem] sm:min-h-[1.625rem] px-3 lg:px-[0.88rem] rounded-full text-[0.5625rem] lg:text-[0.625rem] font-semibold">{{ $product->category->name }}</span>
        </div>
    @endif
    <form action="{{ route('cart.add') }}" method="post" class="pt-2 mt-auto"
          x-data x-on:submit.prevent="Livewire.dispatch('cart-add', { productId: {{ $product->id }}, qty: 1 })">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="button button-white button-sm" @disabled($soldOut)>
            <x-ikon name="plus" class="size-4" /><span>{{ $soldOut ? 'Stok habis' : 'Keranjang' }}</span>
        </button>
    </form>
</div>
