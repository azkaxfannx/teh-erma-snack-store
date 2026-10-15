<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function index(Request $request, StockService $stock): View
    {
        $categories = Category::query()->active()->get();
        $active = $categories->firstWhere('slug', (string) $request->query('kategori'));

        $products = Product::query()
            ->visible()
            ->with('category')
            ->when($active, fn ($q) => $q->where('category_id', $active->id))
            ->when($request->filled('cari'), fn ($q) => $q->where('name', 'like', '%'.trim((string) $request->query('cari')).'%'))
            ->get();

        return view('shop.products.index', [
            'products' => $products,
            'categories' => $categories,
            'activeCategory' => $active,
            'search' => (string) $request->query('cari', ''),
            'available' => $stock->availableMap($products->pluck('id')->all()),
        ]);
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
}
