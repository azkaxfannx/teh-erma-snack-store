<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Cart;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Keranjang tamu. Tampilannya hidup di browser (store Alpine "keranjang"): tambah dan ubah jumlah langsung terlihat,
 * lalu keadaan lengkapnya dikirim ke sync() di belakang. Halaman /keranjang dan form tambah biasa tetap ada sebagai
 * cadangan tanpa JavaScript.
 */
class CartController extends Controller
{
    public function show(Request $request): View|JsonResponse
    {
        // dipakai store keranjang saat halaman dipulihkan dari cache "kembali" browser (bfcache)
        if ($request->wantsJson()) {
            return response()->json(Cart::payload());
        }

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

    /**
     * Simpan keadaan keranjang dari browser: {"items": {"<id>": qty, ...}} (JSON), atau form items[<id>]=qty dari
     * navigator.sendBeacon saat halaman ditinggal sebelum sempat tersimpan. Jawabannya keadaan yang SUDAH dicek stok.
     */
    public function sync(Request $request): JsonResponse
    {
        $items = $request->input('items');
        if (! is_array($items)) {
            abort_unless($request->boolean('kosong'), 422, 'Isi keranjang tidak terbaca.');
            $items = [];
        }
        abort_if(count($items) > 200, 422, 'Isi keranjang terlalu banyak.');

        $notices = Cart::replace($items);

        return response()->json([...Cart::payload(), 'pesan' => $notices]);
    }
}
