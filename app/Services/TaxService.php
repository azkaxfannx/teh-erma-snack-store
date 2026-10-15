<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\CashTransaction;
use App\Models\Consignment;
use App\Models\Order;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class TaxService
{
    /**
     * Hitung ringkasan PPh final UMKM untuk satu bulan tertentu.
     *
     * @return array{gross_revenue: int, ytd_before: int, taxable_base: int, tax_amount: int}
     */
    public function summary(int $year, int $month): array
    {
        $grossRevenue = $this->monthlyRevenue($year, $month);

        $ytdBefore = 0;
        for ($m = 1; $m < $month; $m++) {
            $ytdBefore += $this->monthlyRevenue($year, $m);
        }

        $threshold = (int) Settings::get('tax.exempt_threshold', 500000000);
        $ratePercent = (float) Settings::get('tax.rate_percent', 0.5);

        $cumBefore = $ytdBefore;
        $cumAfter = $ytdBefore + $grossRevenue;

        if ($cumAfter <= $threshold) {
            $taxableBase = 0;
        } elseif ($cumBefore >= $threshold) {
            $taxableBase = $grossRevenue;
        } else {
            $taxableBase = $cumAfter - $threshold;
        }

        $taxAmount = (int) round($taxableBase * $ratePercent / 100);

        return [
            'gross_revenue' => $grossRevenue,
            'ytd_before' => $ytdBefore,
            'taxable_base' => $taxableBase,
            'tax_amount' => $taxAmount,
        ];
    }

    /**
     * Hitung total omzet UMKM dalam satu bulan (pesanan lunas tanpa ongkir + titip jual laku).
     */
    public function monthlyRevenue(int $year, int $month): int
    {
        $start = Carbon::create($year, $month, 1)->startOfMonth();
        $end = Carbon::create($year, $month, 1)->endOfMonth();

        $validStatuses = [
            OrderStatus::Paid->value,
            OrderStatus::Processing->value,
            OrderStatus::Shipped->value,
            OrderStatus::Completed->value,
        ];

        $orderRevenue = (int) Order::query()
            ->whereIn('status', $validStatuses)
            ->whereBetween('paid_at', [$start, $end])
            ->selectRaw('COALESCE(SUM(subtotal - COALESCE(discount, 0)), 0) as aggregate')
            ->value('aggregate');

        $consignmentMorphs = [
            Consignment::class,
            (new Consignment)->getMorphClass(),
            'consignment',
        ];

        $consignmentRevenue = (int) CashTransaction::query()
            ->where('type', 'in')
            ->whereIn('reference_type', $consignmentMorphs)
            ->whereBetween('occurred_at', [$start->toDateString(), $end->toDateString()])
            ->sum('amount');

        return $orderRevenue + $consignmentRevenue;
    }
}
