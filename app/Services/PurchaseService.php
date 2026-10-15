<?php

namespace App\Services;

use App\Enums\MaterialMovementType;
use App\Enums\StockMovementType;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Purchase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class PurchaseService
{
    public function __construct(
        protected MaterialService $materialService,
        protected StockService $stockService,
    ) {}

    /**
     * Posting belanja: kunci baris, hitung ulang subtotal dan alokasi other_cost,
     * terima stok bahan atau produk jadi, catat transaksi kas jika ada pembayaran.
     */
    public function post(Purchase $purchase, ?int $cashAccountId, ?int $userId = null): Purchase
    {
        return DB::transaction(function () use ($purchase, $cashAccountId, $userId): Purchase {
            $purchase = Purchase::query()->lockForUpdate()->findOrFail($purchase->id);

            if ($purchase->status !== 'draft') {
                throw new \InvalidArgumentException('Belanja ini sudah diposting.');
            }

            $items = $purchase->items()->with(['material', 'product'])->get();
            if ($items->isEmpty()) {
                throw new \InvalidArgumentException('Belanja tidak memiliki item.');
            }

            // Hitung ulang subtotal dan total dari baris item
            $subtotal = 0;
            foreach ($items as $item) {
                $lineTotal = (int) round((float) $item->qty * (float) $item->unit_price);
                $item->line_total = $lineTotal;
                $subtotal += $lineTotal;
            }

            $otherCost = (int) $purchase->other_cost;
            $total = $subtotal + $otherCost;

            // Alokasikan other_cost sebanding line_total (sisa pembulatan ke item terakhir)
            $itemCount = $items->count();
            $allocatedOtherCost = 0;

            foreach ($items as $index => $item) {
                if ($subtotal > 0 && $otherCost > 0) {
                    if ($index === $itemCount - 1) {
                        $portionOtherCost = $otherCost - $allocatedOtherCost;
                    } else {
                        $portionOtherCost = (int) round(($item->line_total / $subtotal) * $otherCost);
                        $allocatedOtherCost += $portionOtherCost;
                    }
                } else {
                    $portionOtherCost = 0;
                }

                // Item bahan baku atau kemasan
                if ($item->material_id !== null) {
                    $baseQty = $item->baseQty();
                    if ($baseQty <= 0) {
                        throw new \InvalidArgumentException('Jumlah bahan belanja harus lebih dari 0.');
                    }

                    $unitCost = ($item->line_total + $portionOtherCost) / $baseQty;

                    $this->materialService->receive(
                        $item->material,
                        $baseQty,
                        $unitCost,
                        MaterialMovementType::Purchase,
                        $purchase,
                        "Belanja {$purchase->code}",
                        $userId,
                    );
                } elseif ($item->product_id !== null) {
                    // Item produk jadi yang dibeli lalu dikemas ulang
                    $qty = (float) $item->qty;
                    if (fmod($qty, 1.0) !== 0.0 || $qty <= 0) {
                        throw new \InvalidArgumentException('Jumlah produk jadi belanja wajib bilangan bulat lebih dari 0.');
                    }

                    $intQty = (int) $qty;
                    $lot = $item->expires_at ? [
                        'lot_code' => $purchase->code,
                        'expires_at' => $item->expires_at?->toDateString() ?? $item->expires_at,
                    ] : null;

                    $this->stockService->receive(
                        $item->product,
                        $this->stockService->webWarehouseId(),
                        $intQty,
                        StockMovementType::Purchase,
                        $lot,
                        $purchase,
                        "Belanja {$purchase->code}",
                    );
                }

                $item->save();
            }

            // Status bayar dan transaksi kas
            $paidAmount = (int) $purchase->paid_amount;
            if ($purchase->payment_status === 'paid') {
                $paidAmount = $total;
            } elseif ($purchase->payment_status === 'unpaid') {
                $paidAmount = 0;
            } elseif ($purchase->payment_status === 'partial') {
                if ($paidAmount < 1 || $paidAmount >= $total) {
                    throw new \InvalidArgumentException('Jumlah bayar sebagian harus antara 1 sampai total belanja - 1.');
                }
            }

            if ($paidAmount > 0) {
                if (! $cashAccountId) {
                    throw new \InvalidArgumentException('Akun kas wajib diisi untuk belanja yang ada pembayarannya.');
                }

                $category = CashCategory::query()->where('name', 'Belanja bahan')->first();

                CashTransaction::query()->create([
                    'cash_account_id' => $cashAccountId,
                    'cash_category_id' => $category?->id,
                    'type' => 'out',
                    'amount' => $paidAmount,
                    'occurred_at' => $purchase->purchased_at,
                    'description' => "Belanja {$purchase->code} {$purchase->supplierLabel()}",
                    'reference_type' => $purchase->getMorphClass(),
                    'reference_id' => $purchase->getKey(),
                    'user_id' => $userId ?? auth()->id(),
                ]);
            }

            $purchase->forceFill([
                'subtotal' => $subtotal,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'status' => 'posted',
                'posted_at' => now(),
                'user_id' => $userId ?? auth()->id(),
            ])->save();

            return $purchase->refresh();
        });
    }

    /**
     * Format kode: BLJ-{ymd}-{nn} (nn urut per hari, dua digit).
     */
    public function generateCode(string $purchasedAt): string
    {
        $ymd = Carbon::parse($purchasedAt)->format('ymd');
        $prefix = "BLJ-{$ymd}-";

        $last = Purchase::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }
}
