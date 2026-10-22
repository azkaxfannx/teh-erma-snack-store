<?php

namespace App\Http\Controllers\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\ProductReview;
use App\Notifications\AdminAlert;
use App\Services\CheckoutService;
use App\Services\Midtrans\MidtransClient;
use App\Services\PaymentService;
use App\Support\Penanda;
use App\Support\PerangkatPush;
use App\Support\PesananSaya;
use App\Support\Phone;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Halaman status pesanan untuk pembeli tamu. Link-nya memuat token acak, jadi nomor pesanan saja tidak cukup untuk
 * membuka data pembeli. Status TIDAK dibaca dari parameter redirect Midtrans: selalu dari database, dan kalau masih
 * menunggu, dicek ke Status API (paling sering tiap 15 detik per pesanan).
 */
class OrderStatusController extends Controller
{
    public function show(Request $request, string $code, string $token, PaymentService $payments, MidtransClient $midtrans): View
    {
        $order = $this->find($code, $token);
        $this->syncIfPending($order, $payments);
        $order->load(['items.product', 'payments', 'reviews']);
        // halaman pesanan yang dibuka di perangkat ini masuk daftar "Pesanan saya" perangkat ini (tab Pesanan app belanja)
        PesananSaya::catat($request, $order);
        // app belanja: HP ini menerima push kabar status pesanan ini (dibayar, dikirim, selesai, batal)
        PerangkatPush::catat($request, $order);

        return view('shop.order', [
            'penandaUlasan' => Penanda::semua(self::reviewRules()),
            'kolomUlasan' => self::KOLOM_ULASAN,
            'order' => $order,
            'payment' => $order->payments->sortByDesc('id')->first(),
            'paidPayment' => $order->payments->firstWhere('status', PaymentStatus::Paid),
            'snapJs' => $midtrans->snapJsUrl(),
            'clientKey' => $midtrans->clientKey(),
            'justCreated' => (bool) session('order_created'),
        ]);
    }

    /** Buat atau pakai ulang token Snap, dipanggil tombol "Bayar sekarang". */
    public function pay(string $code, string $token, CheckoutService $checkout): JsonResponse
    {
        $order = $this->find($code, $token);

        try {
            $payment = $checkout->startSnapPayment($order);
        } catch (CheckoutException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            Log::error('Snap gagal dibuat', ['order' => $order->code, 'message' => $e->getMessage()]);

            return response()->json(['ok' => false, 'message' => 'Halaman pembayaran belum bisa dibuka. Coba lagi sebentar lagi, atau hubungi kami lewat WhatsApp.'], 502);
        }

        return response()->json(['ok' => true, 'token' => $payment->snap_token, 'redirect_url' => $payment->redirect_url]);
    }

    /** Dipakai halaman status untuk polling ringan sesudah pembeli menutup popup pembayaran. */
    public function status(string $code, string $token, PaymentService $payments): JsonResponse
    {
        $order = $this->find($code, $token);
        $this->syncIfPending($order, $payments);
        $order->refresh();

        return response()->json([
            'status' => $order->status->value,
            'label' => $order->status->getLabel(),
            'paid' => $order->isPaid(),
        ]);
    }

    /** Label dan id elemen form cek pesanan: label di halaman, nama kolom di pesan error, dan ringkasan error. */
    public const KOLOM_CEK = [
        'code' => ['Nomor pesanan', 'cek-kode'],
        'phone' => ['Nomor WhatsApp', 'cek-hp'],
    ];

    /** Aturan form cek pesanan: dipakai validasi lookup() DAN penanda kolom di halaman (heuristic STANDAR U). */
    public static function lookupRules(): array
    {
        return [
            'code' => ['required', 'string', 'max:30'],
            'phone' => ['required', 'string', 'max:25'],
        ];
    }

    public function lookupForm(): View
    {
        return view('shop.lookup', ['penanda' => Penanda::semua(self::lookupRules()), 'kolom' => self::KOLOM_CEK]);
    }

    /** Label dan id elemen form ulasan di halaman pesanan. */
    public const KOLOM_ULASAN = [
        'product_id' => ['Camilan', 'ulasan-produk'],
        'rating' => ['Nilai', 'ulasan-nilai'],
        'author_name' => ['Nama yang tampil', 'ulasan-nama'],
        'body' => ['Ulasan', 'ulasan-isi'],
    ];

    /**
     * Aturan form ulasan: dipakai validasi review() DAN penanda kolom di halaman (heuristic STANDAR U).
     *
     * @param  list<int>  $productIds  produk di pesanan ini yang belum diulas
     */
    public static function reviewRules(array $productIds = []): array
    {
        return [
            'product_id' => ['required', 'integer', Rule::in($productIds)],
            'rating' => ['required', 'integer', 'between:1,5'],
            'author_name' => ['required', 'string', 'max:60'],
            'body' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * Ulasan dari pembeli: hanya lewat halaman pesanan bertoken, pesanan web yang sudah dikirim atau selesai, satu ulasan
     * per produk per pesanan. Tayang sesudah disetujui admin (panel Ulasan).
     */
    public function review(Request $request, string $code, string $token): RedirectResponse
    {
        $order = $this->find($code, $token);
        abort_unless($order->canBeReviewed(), 404);

        $data = $request->validate(self::reviewRules($order->reviewableProductIds()), [
            'product_id.in' => 'Camilan ini sudah kamu ulas, atau tidak ada di pesanan ini.',
            // helper di bawah bintang sudah berbunyi "Pilih 1 sampai 5 bintang", jadi error-nya menyebut yang kurang saja
            'rating.required' => 'Nilai belum dipilih.',
            'rating.between' => 'Pilih nilai 1 sampai 5 bintang.',
        ], Penanda::atribut(self::KOLOM_ULASAN));

        // createOrFirst: klik ganda lolos validasi dua kali, unique(order_id, product_id) yang menahan baris kedua
        $review = ProductReview::query()->createOrFirst([
            'product_id' => (int) $data['product_id'],
            'order_id' => $order->id,
        ], [
            'author_name' => trim($data['author_name']),
            'rating' => (int) $data['rating'],
            'body' => filled($data['body'] ?? null) ? trim($data['body']) : null,
        ]);
        if ($review->wasRecentlyCreated) {
            AdminAlert::reviewSubmitted($review);
        }

        return redirect()->to($order->statusUrl().'#ulasan')
            ->with('ulasan_terkirim', 'Terima kasih! Ulasanmu tayang di halaman produk sesudah dicek admin.');
    }

    public function lookup(Request $request): RedirectResponse
    {
        $data = $request->validate(self::lookupRules(), [], Penanda::atribut(self::KOLOM_CEK));

        $phone = Phone::normalize($data['phone']);
        $order = Order::query()
            ->where('code', strtoupper(trim($data['code'])))
            ->where('customer_phone', $phone)
            ->first();

        if (! $order) {
            return back()->withInput()->withErrors(['code' => 'Pesanan tidak ditemukan. Cek lagi nomor pesanan dan nomor WhatsApp yang dipakai saat memesan.']);
        }

        return redirect()->to($order->statusUrl());
    }

    private function find(string $code, string $token): Order
    {
        $order = Order::query()->where('code', $code)->first();
        abort_if(! $order || ! hash_equals($order->access_token, $token), 404);

        return $order;
    }

    private function syncIfPending(Order $order, PaymentService $payments): void
    {
        if ($order->status !== OrderStatus::PendingPayment) {
            return;
        }

        $payment = $order->payments()
            ->where('status', PaymentStatus::Pending->value)
            ->whereIn('method', [PaymentMethod::MidtransSnap->value, PaymentMethod::MidtransQris->value])
            ->latest('id')
            ->first();
        if (! $payment) {
            return;
        }

        if (Cache::add('sync-payment:'.$payment->id, 1, now()->addSeconds(15))) {
            $payments->syncFromMidtrans($payment);
        }
    }
}
