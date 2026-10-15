<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\CashTransaction;
use App\Models\Payment;
use App\Services\CashJournalService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('toko:jurnal-kas')]
#[Description('Buat jurnal kas dari pembayaran lunas dan pengembalian dana yang belum tercatat')]
class RebuildCashJournal extends Command
{
    public function handle(CashJournalService $journal): int
    {
        $created = 0;

        $paidPayments = Payment::query()
            ->where('status', PaymentStatus::Paid->value)
            ->orderBy('id')
            ->get();

        foreach ($paidPayments as $payment) {
            $hasIn = CashTransaction::query()
                ->where('type', 'in')
                ->where('reference_type', $payment->getMorphClass())
                ->where('reference_id', $payment->getKey())
                ->exists();

            if (! $hasIn) {
                $tx = $journal->recordPayment($payment);
                if ($tx) {
                    $created++;
                }
            }
        }

        $refundedPayments = Payment::query()
            ->where('status', PaymentStatus::Refunded->value)
            ->orderBy('id')
            ->get();

        foreach ($refundedPayments as $payment) {
            $hasOut = CashTransaction::query()
                ->where('type', 'out')
                ->where('reference_type', $payment->getMorphClass())
                ->where('reference_id', $payment->getKey())
                ->exists();

            if (! $hasOut) {
                $tx = $journal->recordRefund($payment);
                if ($tx) {
                    $created++;
                }
            }
        }

        $this->info("Jurnal kas berhasil diproses: {$created} transaksi baru dibuat.");

        return self::SUCCESS;
    }
}
