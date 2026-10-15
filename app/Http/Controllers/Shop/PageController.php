<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Contracts\View\View;

class PageController extends Controller
{
    public function show(Page $page): View
    {
        abort_unless($page->is_published, 404);

        return view('shop.page', [
            'page' => $page,
            'body' => self::renderTokens($page->body),
        ]);
    }

    public function faq(): View
    {
        return view('shop.faq', [
            'faqs' => Faq::query()->published()->get()->map(function (Faq $faq) {
                // jawaban FAQ teks biasa: escape dulu, baru token kontak diganti tautan
                $faq->answer = self::renderTokens(nl2br(e($faq->answer)));

                return $faq;
            }),
        ]);
    }

    public function contact(): View
    {
        return view('shop.contact');
    }

    /** Ganti token isi halaman dengan nilai Pengaturan Toko supaya kontak di halaman legal selalu terbaru. */
    public static function renderTokens(string $html): string
    {
        $wa = Phone::display(Settings::whatsapp());
        $email = (string) Settings::get('store.email', '');

        return strtr($html, [
            '{nama_toko}' => e(Settings::storeName()),
            '{alamat}' => e(Settings::fullAddress()),
            '{whatsapp}' => '<a href="'.e(Phone::waLink(Settings::whatsapp())).'" rel="noopener">'.e($wa).'</a>',
            '{email}' => '<a href="mailto:'.e($email).'">'.e($email).'</a>',
            '{waktu_proses}' => e((string) Settings::get('shipping.process_days', '1 sampai 2 hari kerja')),
        ]);
    }
}
