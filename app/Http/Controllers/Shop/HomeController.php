<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Product;
use App\Models\Testimonial;
use App\Services\StockService;
use Illuminate\Contracts\View\View;

class HomeController extends Controller
{
    public function __invoke(StockService $stock): View
    {
        $products = Product::query()->visible()->with('category')->get();

        return view('shop.home', [
            'products' => $products,
            'featured' => $products->where('is_featured', true)->values(),
            'categories' => Category::query()->active()->withCount(['products' => fn ($q) => $q->where('is_active', true)])->get(),
            'testimonials' => Testimonial::query()->published()->limit(6)->get(),
            'faqs' => Faq::query()->published()->limit(5)->get(),
            'available' => $stock->availableMap($products->pluck('id')->all()),
        ]);
    }
}
