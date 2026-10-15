<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Services\Midtrans\MidtransClient;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * HTTP notification Midtrans. Urutannya: simpan payload mentah, verifikasi signature (timing-safe), ambil ulang
 * status dari Status API (notifikasi bisa dobel dan tidak berurutan), terapkan idempoten, jawab 200 cepat.
 */
class MidtransNotificationController extends Controller
{
    public function __invoke(Request $request, MidtransClient $midtrans, PaymentService $payments): JsonResponse
    {
        $payload = $request->json()->all() ?: $request->all();

        $log = PaymentNotification::query()->create([
            'provider' => 'midtrans',
            'reference' => isset($payload['order_id']) ? mb_substr((string) $payload['order_id'], 0, 60) : null,
            'transaction_status' => $payload['transaction_status'] ?? null,
            'status_code' => isset($payload['status_code']) ? (string) $payload['status_code'] : null,
            'gross_amount' => isset($payload['gross_amount']) ? (string) $payload['gross_amount'] : null,
            'payment_type' => $payload['payment_type'] ?? null,
            'signature_valid' => false,
            'payload' => array_diff_key($payload, array_flip(['signature_key'])),
            'ip' => $request->ip(),
        ]);

        if (! $midtrans->verifySignature($payload)) {
            $log->forceFill(['result' => 'invalid_signature', 'processed_at' => now()])->save();

            // 200 supaya Midtrans tidak mengulang kiriman palsu; tidak ada yang diubah
            return response()->json(['ok' => false, 'message' => 'invalid signature']);
        }

        $log->forceFill(['signature_valid' => true])->save();

        $payment = Payment::query()->where('reference', (string) $payload['order_id'])->first();
        if (! $payment) {
            $log->forceFill(['result' => 'unknown_reference', 'processed_at' => now()])->save();

            return response()->json(['ok' => true, 'message' => 'unknown order']);
        }

        try {
            // status diambil ulang dari Status API; kalau Status API gagal, payload yang signature-nya valid dipakai
            $status = $midtrans->status($payment->reference) ?? $payload;
            $result = $payments->applyMidtransStatus($payment, $status);
            $log->forceFill(['result' => $result, 'processed_at' => now()])->save();
        } catch (Throwable $e) {
            Log::error('Gagal memproses notifikasi Midtrans', ['reference' => $payment->reference, 'message' => $e->getMessage()]);
            $log->forceFill(['result' => 'error: '.mb_substr($e->getMessage(), 0, 200)])->save();

            // 500 = Midtrans mengulang sekali; scheduler toko:sinkron-pembayaran tetap jadi jaring pengaman
            return response()->json(['ok' => false], 500);
        }

        return response()->json(['ok' => true, 'result' => $result]);
    }
}
