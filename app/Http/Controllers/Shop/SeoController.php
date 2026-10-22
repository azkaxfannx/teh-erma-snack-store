<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductReview;
use App\Services\StockService;
use App\Support\Money;
use App\Support\Phone;
use App\Support\Seo;
use App\Support\Settings;
use App\Support\SiteUrls;
use App\Support\StructuredData;
use Illuminate\Http\Response;

/**
 * Berkas untuk mesin: sitemap, robots, llms.txt (agen AI), feed Google Merchant Center, dan kunci IndexNow. Semua
 * dirakit dari database saat diminta, dan daftar URL-nya satu sumber (App\Support\SiteUrls).
 */
class SeoController extends Controller
{
    /** Kategori taksonomi produk Google (taxonomy-with-ids.en-US.txt): 2392 Snack Foods > Chips, 423 Snack Foods. */
    private const GOOGLE_CATEGORY = ['keripik' => 2392, 'kerupuk' => 2392];

    private const GOOGLE_CATEGORY_DEFAULT = 423;

    public function sitemap(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">'."\n";
        foreach (SiteUrls::all() as $u) {
            $xml .= '  <url><loc>'.e($u['loc']).'</loc>'.($u['lastmod'] ? '<lastmod>'.$u['lastmod'].'</lastmod>' : '');
            foreach ($u['images'] as $img) {
                $xml .= '<image:image><image:loc>'.e($img).'</image:loc></image:image>';
            }
            $xml .= "</url>\n";
        }
        $xml .= "</urlset>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    /**
     * Semua perayap, termasuk perayap mesin pencari dan AI (Googlebot, Bingbot, OAI-SearchBot, GPTBot, ClaudeBot,
     * PerplexityBot, Applebot, dan lainnya) boleh membaca halaman publik. Yang dilarang hanya area yang TIDAK pernah
     * ditautkan dari halaman publik. Keranjang, checkout, dan cek pesanan sengaja tidak dilarang: semuanya ditautkan
     * dari tiap halaman, jadi kalau dilarang Google tidak bisa membaca noindex-nya dan alamatnya bisa terindeks
     * sebagai judul telanjang (skill seo-dan-kesiapan-agen bab 13.3). Mereka cukup ber-noindex.
     */
    public function robots(): Response
    {
        $lines = [
            '# '.Settings::storeName().': semua perayap, termasuk perayap AI, boleh membaca halaman publik.',
            '# Ringkasan untuk agen AI: '.route('llms'),
            'User-agent: *',
            'Allow: /',
            'Disallow: /admin',
            'Disallow: /kasir',
            'Disallow: /soundbox',
            'Disallow: /pesanan/',
            '',
            'Sitemap: '.route('sitemap'),
        ];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /** Ringkasan toko dalam Markdown untuk agen AI (llmstxt.org): fakta, produk berikut harga, cara pesan, kebijakan, kontak. */
    public function llms(): Response
    {
        $store = Settings::storeName();
        $products = Product::query()->visible()->with('category')->get();
        $price = Seo::pricePhrase($products);
        $wa = Settings::whatsapp();
        $returnDays = (int) Settings::get('returns.window_days', 2);

        $out = ["# {$store}", ''];
        $out[] = '> '.Seo::squish(implode(' ', array_filter([
            'Toko online camilan kering dari '.Settings::get('store.city').', '.Settings::get('store.province').': keripik, kerupuk, dan aneka snack.',
            $price ? "Harga {$price} per bungkus." : null,
            'Pesan tanpa akun, bayar lewat '.Seo::paymentPhrase().', dikirim ke seluruh Indonesia lewat kurir pilihan.',
            Settings::get('shipping.pickup_enabled', true) ? 'Pembeli di '.Settings::get('store.city').' bisa ambil sendiri (konfirmasi waktu ambil lewat WhatsApp dulu).' : null,
            Settings::get('reseller.enabled', true) ? 'Menerima reseller dari kota mana pun.' : null,
        ])));
        $out[] = '';
        $out[] = Seo::plain((string) Settings::get('store.description'));
        $out[] = '';

        $out[] = '## Produk';
        $out[] = '';
        // nilai pembeli hanya dari ulasan yang sudah tayang di halaman produk (sumber yang sama dengan aggregateRating)
        $nilai = ProductReview::summaries($products->pluck('id')->all());
        foreach ($products as $p) {
            $out[] = '- ['.$p->name.']('.route('products.show', $p).'): '.implode(' ', array_filter([
                Money::rupiah((int) $p->price).' per bungkus'.($p->category ? ', kategori '.$p->category->name : '').'.',
                isset($nilai[$p->id]) ? 'Nilai pembeli '.ProductReview::formatNilai($nilai[$p->id]['rata']).' dari 5 ('.$nilai[$p->id]['jumlah'].' ulasan).' : null,
                $p->tagline ? rtrim(Seo::plain($p->tagline), '.').'.' : null,
                Seo::plain($p->description) ?: null,
            ]));
        }
        $out[] = '';

        $out[] = '## Kategori';
        $out[] = '';
        foreach (Category::query()->active()->get() as $c) {
            $own = $products->where('category_id', $c->id);
            if ($own->isNotEmpty()) {
                $out[] = '- ['.$c->name.']('.route('categories.show', $c).'): '.$own->pluck('name')->implode(', ').'.';
            }
        }
        $out[] = '- [Semua camilan]('.route('products.index').')';
        $out[] = '';

        $out[] = '## Cara pesan, bayar, kirim, dan retur';
        $out[] = '';
        $out[] = '- Pesan di '.route('products.index').' lalu checkout tanpa akun (nama, nomor WhatsApp, alamat). Ongkos kirim dihitung otomatis dari berat dan alamat tujuan.';
        $out[] = '- Bayar lewat '.Seo::paymentPhrase().'. Pesanan diproses dalam '.Settings::get('shipping.process_days', '1 sampai 2 hari kerja').' sesudah dibayar.';
        $out[] = "- Barang salah, rusak, cacat, kedaluwarsa, atau terlambat bisa ditukar atau dananya kembali paling lambat {$returnDays} hari kerja sejak barang diterima.";
        $out[] = '- Status pesanan dan nomor resi: '.route('order.lookup').' (nomor pesanan dan nomor WhatsApp).';
        foreach (Page::query()->published()->orderBy('sort_order')->get() as $page) {
            $out[] = '- ['.$page->title.']('.$page->url().')'.($page->excerpt ? ': '.Seo::plain($page->excerpt) : '');
        }
        $out[] = '';

        $faqs = Faq::query()->published()->get();
        if ($faqs->isNotEmpty()) {
            $out[] = '## Pertanyaan yang sering ditanya';
            $out[] = '';
            foreach ($faqs as $faq) {
                $out[] = '- **'.Seo::squish($faq->question).'** '.Seo::plain(PageController::renderTokens((string) $faq->answer));
            }
            $out[] = '- Selengkapnya: '.route('faq');
            $out[] = '';
        }

        if (Settings::get('reseller.enabled', true)) {
            $out[] = '## Reseller';
            $out[] = '';
            $out[] = '- [Daftar reseller]('.route('reseller').'): '.Seo::plain((string) Settings::get('reseller.summary'));
            $out[] = '';
        }

        $out[] = '## Kontak';
        $out[] = '';
        if ($wa !== '') {
            $out[] = '- WhatsApp: '.Phone::display($wa).' ('.Phone::waLink($wa).')';
        }
        if ($email = Settings::get('store.email')) {
            $out[] = '- Email: '.$email;
        }
        $out[] = '- Alamat: '.Settings::fullAddress();
        if ($jam = Settings::get('store.opening_hours')) {
            $out[] = '- Jam buka: '.$jam;
        }
        foreach (StructuredData::sameAs() as $url) {
            $out[] = '- '.$url;
        }
        $out[] = '- [Halaman kontak]('.route('contact').')';
        $out[] = '';

        return response(implode("\n", $out), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }

    /**
     * Feed produk untuk Google Merchant Center (RSS 2.0, namespace g). Atribut wajib dari spesifikasi resmi
     * (support.google.com/merchants/answer/7052112): id, title, description, link, image_link, availability, price,
     * brand (produk baru). Tanpa GTIN/MPN: identifier_exists no. Ketersediaan sama dengan tombol di halaman produk.
     */
    public function merchantFeed(StockService $stock): Response
    {
        $products = Product::query()->visible()->with('category')->get();
        $available = $stock->availableMap($products->pluck('id')->all());
        $allowNegative = (bool) Settings::get('stock.allow_negative', false);
        $store = Settings::storeName();
        $g = fn (string $tag, string $value): string => "      <g:{$tag}>".e($value)."</g:{$tag}>\n";

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<rss version="2.0" xmlns:g="http://base.google.com/ns/1.0">'."\n  <channel>\n"
            .'    <title>'.e($store)."</title>\n    <link>".e(url('/'))."</link>\n"
            .'    <description>'.e(Seo::homeDescription())."</description>\n";

        foreach ($products as $p) {
            $buyable = $allowNegative || ($available[$p->id] ?? 0) > 0;
            $images = $p->imageUrls();
            $xml .= "    <item>\n"
                .$g('id', (string) $p->sku)
                .$g('title', $p->name)
                .$g('description', Seo::plain($p->description) ?: (string) $p->tagline ?: $p->name)
                .$g('link', route('products.show', $p))
                .($images ? $g('image_link', $images[0]) : '');
            foreach (array_slice($images, 1, 10) as $img) {
                $xml .= $g('additional_image_link', $img);
            }
            $xml .= $g('availability', $buyable ? 'in_stock' : 'out_of_stock')
                .$g('price', ((int) $p->price).' IDR')
                .$g('condition', 'new')
                .$g('brand', $store)
                .$g('identifier_exists', 'no')
                .$g('google_product_category', (string) (self::GOOGLE_CATEGORY[$p->category?->slug] ?? self::GOOGLE_CATEGORY_DEFAULT))
                .($p->category ? $g('product_type', $p->category->name) : '')
                ."    </item>\n";
        }
        $xml .= "  </channel>\n</rss>\n";

        return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
    }

    public function indexNowKey(string $indexNowKey): Response
    {
        abort_unless(hash_equals(Seo::indexNowKey(), $indexNowKey), 404);

        return response(Seo::indexNowKey(), 200, ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
