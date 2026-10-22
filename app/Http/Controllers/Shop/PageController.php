<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Models\Faq;
use App\Models\Page;
use App\Support\Phone;
use App\Support\Seo;
use App\Support\Settings;
use App\Support\ShippingSchedule;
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
                // jawaban FAQ berupa HTML dari RichEditor panel (sama seperti isi halaman), token kontak diganti nilainya
                $faq->answer = self::renderTokens((string) $faq->answer);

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
            // jadwal kirim (owner 22 Okt 2026), sama dengan halaman produk, checkout, llms.txt, dan ShippingService di data
            // terstruktur. {waktu_proses} token lama ("dalam 1 sampai 2 hari kerja"), tetap jalan untuk isi yang belum diganti
            '{jadwal_kirim}' => e(ShippingSchedule::policySentence()),
            '{waktu_proses}' => e(ShippingSchedule::processPhrase()),
            // sama dengan merchantReturnDays di data terstruktur (StructuredData::returnPolicy) dan llms.txt
            '{batas_retur}' => e(((int) Settings::get('returns.window_days', 2)).' hari kerja'),
            // cara bayar yang aktif di Pengaturan Toko, sama dengan accordion produk, deskripsi meta, dan llms.txt
            '{cara_bayar}' => e(Seo::paymentPhrase()),
        ]);
    }
}
