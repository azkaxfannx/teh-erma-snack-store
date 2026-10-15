<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Consignment;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;

class ConsignmentService
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Kirim titip jual ke warung/toko. Mengurangi stok produk di lokasi konsinyasi.
     */
    public function send(Consignment $c): void
    {
        DB::transaction(function () use ($c): void {
            $guard = ! (bool) Settings::get('stock.allow_negative', false);

            $c->loadMissing(['items.product']);

            foreach ($c->items as $item) {
                $this->stockService->issue(
                    product: $item->product,
                    warehouseId: $c->warehouse_id,
                    qty: $item->qty_consigned,
                    type: StockMovementType::ConsignmentOut,
                    reference: $c,
                    note: "Titip jual {$c->code}",
                    guard: $guard,
                );
            }

            $c->status = 'open';
            $c->save();
        });
    }

    /**
     * Setor hasil titip jual: barang laku menghasilkan kas masuk, barang sisa kembali ke stok.
     *
     * @param array<int, array{sold: int, returned: int}> $hasil
     */
    public function settle(Consignment $c, array $hasil, ?int $cashAccountId, ?int $userId = null): ?CashTransaction
    {
        return DB::transaction(function () use ($c, $hasil, $cashAccountId, $userId): ?CashTransaction {
            $c = Consignment::query()->lockForUpdate()->with(['items.product', 'customer'])->findOrFail($c->id);

            if ($c->status !== 'open') {
                throw new \InvalidArgumentException('Titip jual ini sudah ditutup.');
            }

            $totalMoney = 0;

            foreach ($c->items as $item) {
                if (! isset($hasil[$item->id])) {
                    throw new \InvalidArgumentException("Hasil setor untuk produk {$item->product->name} tidak ditemukan.");
                }

                $sold = (int) ($hasil[$item->id]['sold'] ?? 0);
                $returned = (int) ($hasil[$item->id]['returned'] ?? 0);
                $remaining = $item->remaining();

                if ($sold + $returned !== $remaining) {
                    throw new \InvalidArgumentException("Jumlah terjual dan kembali produk {$item->product->name} harus sama dengan sisa ({$remaining}).");
                }

                if ($returned > 0) {
                    $this->stockService->receive(
                        product: $item->product,
                        warehouseId: $c->warehouse_id,
                        qty: $returned,
                        type: StockMovementType::ConsignmentReturn,
                        lot: null,
                        reference: $c,
                        note: "Retur titip jual {$c->code}",
                    );
                }

                $item->qty_sold += $sold;
                $item->qty_returned += $returned;
                $item->save();

                $totalMoney += $sold * $item->price;
            }

            $transaction = null;
            if ($totalMoney > 0) {
                if (! $cashAccountId) {
                    throw new \InvalidArgumentException('Akun kas wajib dipilih jika ada penjualan.');
                }

                $category = CashCategory::query()->where('name', 'Penjualan')->first();
                if (! $category) {
                    $category = CashCategory::query()->firstOrCreate(
                        ['name' => 'Penjualan', 'type' => 'income'],
                        ['is_system' => true]
                    );
                }

                $customerName = $c->customer?->name ?? 'Pelanggan';

                $transaction = CashTransaction::query()->create([
                    'cash_account_id' => $cashAccountId,
                    'cash_category_id' => $category->id,
                    'type' => 'in',
                    'amount' => $totalMoney,
                    'occurred_at' => now()->toDateString(),
                    'description' => "Titip jual {$c->code} {$customerName}",
                    'reference_type' => $c->getMorphClass(),
                    'reference_id' => $c->id,
                    'user_id' => $userId,
                ]);
            }

            $c->status = 'settled';
            $c->save();

            return $transaction;
        });
    }

    /**
     * Batalkan titip jual: semua sisa barang dikembalikan ke stok.
     */
    public function cancel(Consignment $c, ?int $userId = null): void
    {
        DB::transaction(function () use ($c): void {
            $c = Consignment::query()->lockForUpdate()->with(['items.product'])->findOrFail($c->id);

            if ($c->status !== 'open') {
                throw new \InvalidArgumentException('Titip jual ini sudah ditutup.');
            }

            if ($c->items->sum('qty_sold') > 0) {
                throw new \InvalidArgumentException('Titip jual yang sudah memiliki penjualan tidak dapat dibatalkan.');
            }

            foreach ($c->items as $item) {
                $remaining = $item->remaining();
                if ($remaining > 0) {
                    $this->stockService->receive(
                        product: $item->product,
                        warehouseId: $c->warehouse_id,
                        qty: $remaining,
                        type: StockMovementType::ConsignmentReturn,
                        lot: null,
                        reference: $c,
                        note: "Batal titip jual {$c->code}",
                    );

                    $item->qty_returned += $remaining;
                    $item->save();
                }
            }

            $c->status = 'cancelled';
            $c->save();
        });
    }
}
