<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Service laporan penjualan tunggal untuk widget dashboard dan halaman laporan.
 * Penjualan dihitung dari pesanan berstatus Paid, Processing, Shipped, atau Completed (isPaidLike()),
 * berdasarkan paid_at (Asia/Jakarta).
 * Omzet = subtotal - discount (ongkir dilaporkan terpisah).
 * HPP dihitung dari baris order_items yang memiliki cost_price.
 */
class SalesReportService
{
    /** Status yang dihitung sebagai penjualan yang sah. */
    public const PAID_STATUSES = [
        OrderStatus::Paid,
        OrderStatus::Processing,
        OrderStatus::Shipped,
        OrderStatus::Completed,
    ];

    /**
     * Builder dasar untuk pesanan yang masuk hitungan penjualan dalam rentang paid_at.
     */
    public function ordersQuery(
        CarbonInterface $from,
        CarbonInterface $until,
        string|OrderChannel|null $channel = null,
    ): Builder {
        $channelValue = $channel instanceof OrderChannel ? $channel->value : $channel;

        return Order::query()
            ->whereIn('status', self::PAID_STATUSES)
            ->whereBetween('paid_at', [
                $from->copy()->startOfDay(),
                $until->copy()->endOfDay(),
            ])
            ->when(
                filled($channelValue),
                fn (Builder $q) => $q->where('channel', $channelValue),
            );
    }

    /**
     * Ringkasan penjualan: jumlah pesanan, pcs, omzet, ongkir, rata-rata, HPP, laba kotor, dan pcs tanpa HPP.
     *
     * @return array<string, int|float>
     */
    public function summary(
        CarbonInterface $from,
        CarbonInterface $until,
        string|OrderChannel|null $channel = null,
    ): array {
        $orders = $this->ordersQuery($from, $until, $channel)
            ->with(['items'])
            ->get();

        $ordersCount = $orders->count();
        $omzet = 0;
        $shippingCost = 0;
        $totalPcs = 0;
        $hpp = 0;
        $revenueWithCost = 0;
        $pcsWithoutCost = 0;

        foreach ($orders as $order) {
            $orderOmzet = max(0, (int) $order->subtotal - (int) $order->discount);
            $omzet += $orderOmzet;
            $shippingCost += (int) $order->shipping_cost;

            $orderSubtotal = (int) $order->subtotal;
            $ratio = $orderSubtotal > 0 ? $orderOmzet / $orderSubtotal : 0;

            foreach ($order->items as $item) {
                $qty = (int) $item->qty;
                $totalPcs += $qty;

                if ($item->cost_price !== null) {
                    $itemCost = (float) $item->cost_price;
                    $hpp += (int) round($qty * $itemCost);

                    // Omzet dari baris ber-HPP proporsional terhadap diskon pesanan
                    $itemRevenue = (int) round(((int) $item->line_total) * $ratio);
                    $revenueWithCost += $itemRevenue;
                } else {
                    $pcsWithoutCost += $qty;
                }
            }
        }

        $grossProfit = $revenueWithCost - $hpp;
        $avgPerOrder = $ordersCount > 0 ? (int) round($omzet / $ordersCount) : 0;

        return [
            'orders_count' => $ordersCount,
            'jumlah_pesanan' => $ordersCount,
            'pcs' => $totalPcs,
            'total_pcs' => $totalPcs,
            'omzet' => $omzet,
            'revenue' => $omzet,
            'net_sales' => $omzet,
            'shipping_cost' => $shippingCost,
            'ongkir' => $shippingCost,
            'average_order_value' => $avgPerOrder,
            'rata_rata_per_pesanan' => $avgPerOrder,
            'avg_per_order' => $avgPerOrder,
            'hpp' => $hpp,
            'cogs' => $hpp,
            'laba_kotor' => $grossProfit,
            'gross_profit' => $grossProfit,
            'pcs_without_cost' => $pcsWithoutCost,
            'pcs_tanpa_hpp' => $pcsWithoutCost,
        ];
    }

    /**
     * Penjualan per produk, diurutkan berdasarkan omzet terbesar.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function byProduct(
        CarbonInterface $from,
        CarbonInterface $until,
        string|OrderChannel|null $channel = null,
    ): Collection {
        $orders = $this->ordersQuery($from, $until, $channel)
            ->with(['items.product'])
            ->get();

        $products = [];

        foreach ($orders as $order) {
            $orderOmzet = max(0, (int) $order->subtotal - (int) $order->discount);
            $orderSubtotal = (int) $order->subtotal;
            $ratio = $orderSubtotal > 0 ? $orderOmzet / $orderSubtotal : 0;

            foreach ($order->items as $item) {
                $key = $item->product_id ?? ('name:'.$item->name);

                if (! isset($products[$key])) {
                    $products[$key] = [
                        'product_id' => $item->product_id,
                        'name' => $item->name,
                        'sku' => $item->sku,
                        'pcs' => 0,
                        'omzet' => 0,
                        'hpp' => 0,
                        'revenue_with_cost' => 0,
                        'pcs_without_cost' => 0,
                    ];
                }

                $qty = (int) $item->qty;
                $products[$key]['pcs'] += $qty;

                $itemRevenue = (int) round(((int) $item->line_total) * $ratio);
                $products[$key]['omzet'] += $itemRevenue;

                if ($item->cost_price !== null) {
                    $itemCost = (float) $item->cost_price;
                    $products[$key]['hpp'] += (int) round($qty * $itemCost);
                    $products[$key]['revenue_with_cost'] += $itemRevenue;
                } else {
                    $products[$key]['pcs_without_cost'] += $qty;
                }
            }
        }

        return collect($products)
            ->map(function (array $row): array {
                $row['laba_kotor'] = $row['revenue_with_cost'] - $row['hpp'];
                $row['gross_profit'] = $row['laba_kotor'];
                $row['pcs_tanpa_hpp'] = $row['pcs_without_cost'];

                return $row;
            })
            ->sortByDesc('omzet')
            ->values();
    }

    /**
     * Penjualan per saluran (OrderChannel).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function byChannel(
        CarbonInterface $from,
        CarbonInterface $until,
        string|OrderChannel|null $channel = null,
    ): Collection {
        $orders = $this->ordersQuery($from, $until, $channel)
            ->with(['items'])
            ->get();

        $channels = [];

        foreach ($orders as $order) {
            $chKey = $order->channel instanceof OrderChannel ? $order->channel->value : (string) $order->channel;

            if (! isset($channels[$chKey])) {
                $channelEnum = $order->channel instanceof OrderChannel ? $order->channel : OrderChannel::tryFrom($chKey);
                $channels[$chKey] = [
                    'channel' => $chKey,
                    'channel_label' => $channelEnum?->getLabel() ?? ucfirst($chKey),
                    'orders_count' => 0,
                    'pcs' => 0,
                    'omzet' => 0,
                    'ongkir' => 0,
                    'shipping_cost' => 0,
                    'hpp' => 0,
                    'revenue_with_cost' => 0,
                ];
            }

            $orderOmzet = max(0, (int) $order->subtotal - (int) $order->discount);
            $orderSubtotal = (int) $order->subtotal;
            $ratio = $orderSubtotal > 0 ? $orderOmzet / $orderSubtotal : 0;

            $channels[$chKey]['orders_count']++;
            $channels[$chKey]['omzet'] += $orderOmzet;
            $channels[$chKey]['ongkir'] += (int) $order->shipping_cost;
            $channels[$chKey]['shipping_cost'] += (int) $order->shipping_cost;

            foreach ($order->items as $item) {
                $qty = (int) $item->qty;
                $channels[$chKey]['pcs'] += $qty;

                if ($item->cost_price !== null) {
                    $itemCost = (float) $item->cost_price;
                    $channels[$chKey]['hpp'] += (int) round($qty * $itemCost);
                    $channels[$chKey]['revenue_with_cost'] += (int) round(((int) $item->line_total) * $ratio);
                }
            }
        }

        return collect($channels)
            ->map(function (array $row): array {
                $row['laba_kotor'] = $row['revenue_with_cost'] - $row['hpp'];
                $row['gross_profit'] = $row['laba_kotor'];

                return $row;
            })
            ->sortByDesc('omzet')
            ->values();
    }

    /**
     * Omzet harian dari $from sampai $until (inklusif), mengisi 0 untuk hari tanpa penjualan.
     *
     * @return array<string, int> tanggal (Y-m-d) => omzet
     */
    public function daily(
        CarbonInterface $from,
        CarbonInterface $until,
        string|OrderChannel|null $channel = null,
    ): array {
        $cursor = $from->copy()->startOfDay();
        $end = $until->copy()->endOfDay();

        // Inisialisasi semua tanggal dengan nilai 0
        $days = [];
        $temp = $cursor->copy();
        while ($temp->lte($end)) {
            $days[$temp->format('Y-m-d')] = 0;
            $temp->addDay();
        }

        $orders = $this->ordersQuery($from, $until, $channel)->get();

        foreach ($orders as $order) {
            if (! $order->paid_at) {
                continue;
            }

            $dayKey = Carbon::parse($order->paid_at)->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d');
            if (array_key_exists($dayKey, $days)) {
                $orderOmzet = max(0, (int) $order->subtotal - (int) $order->discount);
                $days[$dayKey] += $orderOmzet;
            }
        }

        return $days;
    }
}
