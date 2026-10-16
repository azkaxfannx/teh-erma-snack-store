<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class ProductController extends Controller
{
    /**
     * Katalog semua produk dan hasil pencarian. Filter kategori tanpa kata cari dialihkan 301 ke /kategori/{slug},
     * supaya tiap kategori punya SATU alamat kanonik (judul, deskripsi, dan canonical sendiri) dan /produk?kategori=
     * tidak pernah jadi halaman kembar.
     */
    public function index(Request $request, StockService $stock): View|RedirectResponse
    {
        $categories = Category::query()->active()->get();
        $slug = (string) $request->query('kategori', '');
        $search = trim((string) $request->query('cari', ''));

        if ($slug !== '' && $search === '') {
            $category = $categories->firstWhere('slug', $slug);

            return $category
                ? redirect()->route('categories.show', $category, 301)
                : redirect()->route('products.index', [], 301);
        }

        return $this->listing($stock, $categories, $categories->firstWhere('slug', $slug), $search);
    }

    public function category(Category $category, StockService $stock): View
    {
        abort_unless($category->is_active, 404);

        return $this->listing($stock, Category::query()->active()->get(), $category, '');
    }

    public function show(Product $product, StockService $stock): View
    {
        abort_unless($product->is_active, 404);
        $product->load(['category', 'permits']);

        $related = Product::query()
            ->visible()
            ->whereKeyNot($product->id)
            ->when($product->category_id, fn ($q) => $q->orderByRaw('category_id = ? desc', [$product->category_id]))
            ->limit(4)
            ->get();

        return view('shop.products.show', [
            'product' => $product,
            'related' => $related,
            'available' => $stock->availableMap([$product->id, ...$related->pluck('id')->all()]),
        ]);
    }

    /**
     * Semua produk halaman ini SELALU dirender; kata cari hanya menentukan mana yang tampil saat dimuat. Saring
     * berikutnya dikerjakan Alpine di browser tanpa memuat ulang halaman (heuristic STANDAR BF), dan cara menyaringnya
     * sama dengan cocokCari() di sini.
     *
     * @param  Collection<int, Category>  $categories
     */
    private function listing(StockService $stock, Collection $categories, ?Category $active, string $search): View
    {
        $products = Product::query()
            ->visible()
            ->with('category')
            ->when($active, fn ($q) => $q->where('category_id', $active->id))
            ->get();

        return view('shop.products.index', [
            'products' => $products,
            'cocok' => $products->filter(fn (Product $p): bool => self::cocokCari($p->name, $search))->pluck('id')->all(),
            'categories' => $categories,
            'activeCategory' => $active,
            'search' => $search,
            'available' => $stock->availableMap($products->pluck('id')->all()),
        ]);
    }

    /** Nama produk memuat kata cari, tanpa beda huruf besar kecil (sama dengan cocok() Alpine di katalog). */
    public static function cocokCari(string $name, string $search): bool
    {
        $search = mb_strtolower(trim($search));

        return $search === '' || str_contains(mb_strtolower($name), $search);
    }
}
