<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Product;
use Illuminate\Http\Response;

class SeoController extends Controller
{
    public function sitemap(): Response
    {
        $urls = [
            ['loc' => route('home'), 'lastmod' => null],
            ['loc' => route('products.index'), 'lastmod' => null],
            ['loc' => route('reseller'), 'lastmod' => null],
            ['loc' => route('faq'), 'lastmod' => null],
            ['loc' => route('contact'), 'lastmod' => null],
        ];

        foreach (Product::query()->visible()->get() as $product) {
            $urls[] = ['loc' => route('products.show', $product), 'lastmod' => $product->updated_at?->toAtomString()];
        }
        foreach (Page::query()->published()->get() as $page) {
            $urls[] = ['loc' => $page->url(), 'lastmod' => $page->updated_at?->toAtomString()];
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '')."</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function robots(): Response
    {
        $lines = [
            'User-agent: *',
            'Disallow: /admin',
            'Disallow: /kasir',
            'Disallow: /soundbox',
            'Disallow: /checkout',
            'Disallow: /keranjang',
            'Disallow: /pesanan/',
            'Disallow: /livewire',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
