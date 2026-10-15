<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Halaman keranjang penuh (cadangan tanpa JavaScript) dan tombol tambah ke keranjang lewat form biasa.
 * Laci keranjang (drawer) memakai komponen Livewire yang membaca session yang sama.
 */
class CartController extends Controller
{
    public function show(): View
    {
        return view('shop.cart', ['quote' => Cart::quote()]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty' => ['nullable', 'integer', 'min:1', 'max:'.Cart::maxQty()],
        ]);

        $product = Product::query()->visible()->findOrFail($data['product_id']);
        Cart::add($product->id, (int) ($data['qty'] ?? 1));

        return redirect()->route('cart.show')->with('status', $product->name.' masuk keranjang.');
    }
}
