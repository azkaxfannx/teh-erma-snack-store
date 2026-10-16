<?php

namespace App\Livewire\Shop;

use App\Models\Product;
use App\Services\Pricing\PriceQuote;
use App\Services\StockService;
use App\Support\Analytics;
use App\Support\Cart;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Laci keranjang yang meluncur dari kanan, dipasang di layout toko. Tombol tambah di halaman mana pun memanggil
 * Livewire.dispatch('cart-add', { productId, qty }); laci terbuka dan menampilkan isi terbaru.
 */
class CartDrawer extends Component
{
    public bool $open = false;

    public ?string $notice = null;

    #[Computed]
    public function quote(): PriceQuote
    {
        return Cart::quote();
    }

    /** @return array<int,int> */
    #[Computed]
    public function stock(): array
    {
        $ids = array_map(fn ($line) => $line->product->id, $this->quote->lines);

        return app(StockService::class)->availableMap($ids);
    }

    #[On('cart-open')]
    public function show(): void
    {
        $this->open = true;
        $this->notice = null;
    }

    #[On('cart-add')]
    public function add(int $productId, int $qty = 1): void
    {
        $product = Product::query()->visible()->find($productId);
        if (! $product) {
            $this->notice = 'Produk ini sedang tidak dijual.';
            $this->open = true;

            return;
        }

        $current = Cart::items()[$product->id] ?? 0;
        $wanted = $current + max(1, $qty);
        $limit = $this->limitFor($product);
        if ($limit !== null && $wanted > $limit) {
            $wanted = $limit;
            $this->notice = $limit > 0 ? "Stok {$product->name} tinggal {$limit}." : "Stok {$product->name} sedang habis.";
        } else {
            $this->notice = null;
        }

        if ($wanted > 0) {
            Cart::set($product->id, $wanted);
        }
        if ($wanted > $current) {
            // GA4 add_to_cart, diteruskan ke gtag oleh listener 'ga-event' di layout (production saja)
            $added = $wanted - $current;
            $this->dispatch('ga-event', name: 'add_to_cart', data: [
                'currency' => 'IDR',
                'value' => (int) $product->price * $added,
                'items' => [Analytics::item($product, $added)],
            ]);
        }
        $this->refreshCart();
        $this->open = true;
    }

    public function increment(int $productId): void
    {
        $product = Product::query()->visible()->find($productId);
        if (! $product) {
            return;
        }
        $wanted = (Cart::items()[$productId] ?? 0) + 1;
        $limit = $this->limitFor($product);
        if ($limit !== null && $wanted > $limit) {
            $this->notice = "Stok {$product->name} tinggal {$limit}.";

            return;
        }
        Cart::set($productId, $wanted);
        $this->notice = null;
        $this->refreshCart();
    }

    public function decrement(int $productId): void
    {
        Cart::set($productId, (Cart::items()[$productId] ?? 0) - 1);
        $this->notice = null;
        $this->refreshCart();
    }

    public function remove(int $productId): void
    {
        Cart::remove($productId);
        $this->notice = null;
        $this->refreshCart();
    }

    private function limitFor(Product $product): ?int
    {
        if (Settings::get('stock.allow_negative', false)) {
            return Cart::maxQty();
        }

        return min(Cart::maxQty(), app(StockService::class)->available($product->id));
    }

    private function refreshCart(): void
    {
        unset($this->quote, $this->stock);
        $this->dispatch('cart-count', count: Cart::count());
    }

    public function render(): View
    {
        return view('livewire.shop.cart-drawer');
    }
}
