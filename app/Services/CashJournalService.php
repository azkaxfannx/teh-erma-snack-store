<?php

namespace App\Services;

use App\Enums\CashAccountType;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Payment;

class CashJournalService
{
    /**
     * Catat jurnal kas masuk dari pembayaran lunas. Idempoten per payment.
     */
    public function recordPayment(Payment $payment): ?CashTransaction
    {
        if ($payment->status !== PaymentStatus::Paid) {
            return null;
        }

        $morphClass = $payment->getMorphClass();
        $existing = CashTransaction::query()
            ->where('type', 'in')
            ->where('reference_type', $morphClass)
            ->where('reference_id', $payment->getKey())
            ->first();

        if ($existing) {
            return $existing;
        }

        $account = $this->resolveAccount($payment->method);
        if (! $account) {
            return null;
        }

        $category = CashCategory::query()->where('name', 'Penjualan')->first();
        if (! $category) {
            $category = CashCategory::query()->firstOrCreate(
                ['name' => 'Penjualan', 'type' => 'income'],
                ['is_system' => true]
            );
        }

        $orderCode = $payment->order?->code ?? ('#'.$payment->order_id);
        $channel = $payment->channelLabel();
        $description = "Pembayaran {$orderCode} ({$channel})";
        $occurredAt = $payment->paid_at ? $payment->paid_at->toDateString() : now()->toDateString();

        return CashTransaction::query()->create([
            'cash_account_id' => $account->id,
            'cash_category_id' => $category->id,
            'type' => 'in',
            'amount' => $payment->amount,
            'occurred_at' => $occurredAt,
            'description' => $description,
            'reference_type' => $morphClass,
            'reference_id' => $payment->getKey(),
            'counter_account_id' => null,
            'is_owner_draw' => false,
            'proof' => $payment->proof_path,
            'user_id' => $payment->created_by,
        ]);
    }

    /**
     * Catat jurnal kas keluar dari refund pembayaran. Idempoten per payment.
     */
    public function recordRefund(Payment $payment): ?CashTransaction
    {
        if ($payment->status !== PaymentStatus::Refunded) {
            return null;
        }

        $morphClass = $payment->getMorphClass();
        $existing = CashTransaction::query()
            ->where('type', 'out')
            ->where('reference_type', $morphClass)
            ->where('reference_id', $payment->getKey())
            ->first();

        if ($existing) {
            return $existing;
        }

        $account = $this->resolveAccount($payment->method);
        if (! $account) {
            return null;
        }

        $category = CashCategory::query()->firstOrCreate(
            ['name' => 'Pengembalian dana', 'type' => 'expense'],
            ['is_system' => true]
        );

        $orderCode = $payment->order?->code ?? ('#'.$payment->order_id);
        $description = "Pengembalian dana {$orderCode}";
        // uang keluar terjadi saat refund dicatat, bukan saat pembeli membayar dulu
        $occurredAt = now()->toDateString();

        return CashTransaction::query()->create([
            'cash_account_id' => $account->id,
            'cash_category_id' => $category->id,
            'type' => 'out',
            'amount' => $payment->amount,
            'occurred_at' => $occurredAt,
            'description' => $description,
            'reference_type' => $morphClass,
            'reference_id' => $payment->getKey(),
            'counter_account_id' => null,
            'is_owner_draw' => false,
            'proof' => null,
            'user_id' => $payment->created_by,
        ]);
    }

    private function resolveAccount(PaymentMethod $method): ?CashAccount
    {
        $targetType = match (true) {
            $method->isMidtrans() => CashAccountType::Midtrans,
            $method === PaymentMethod::Cash || $method === PaymentMethod::Cod => CashAccountType::Cash,
            $method === PaymentMethod::BankTransfer => CashAccountType::Bank,
            default => null,
        };

        if ($targetType !== null) {
            $account = CashAccount::query()
                ->where('is_active', true)
                ->where('type', $targetType->value)
                ->first();

            if ($account) {
                return $account;
            }
        }

        return CashAccount::query()
            ->where('is_active', true)
            ->orderBy('id')
            ->first();
    }
}
