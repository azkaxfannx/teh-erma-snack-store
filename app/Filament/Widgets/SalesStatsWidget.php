<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\SalesReportService;
use App\Support\Money;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class SalesStatsWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected ?string $pollingInterval = '60s';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && in_array($user->role, [UserRole::Owner, UserRole::Admin], true);
    }

    protected function getStats(): array
    {
        /** @var SalesReportService $reportService */
        $reportService = app(SalesReportService::class);

        $today = now();
        $yesterday = now()->subDay();

        $todaySummary = $reportService->summary($today, $today);
        $yesterdaySummary = $reportService->summary($yesterday, $yesterday);
        $monthSummary = $reportService->summary(now()->startOfMonth(), $today);

        $todayOmzet = (int) $todaySummary['omzet'];
        $yesterdayOmzet = (int) $yesterdaySummary['omzet'];
        $todayOrders = (int) $todaySummary['orders_count'];

        // Perbandingan kemarin
        $diff = $todayOmzet - $yesterdayOmzet;
        $trendIcon = $diff >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';
        $trendColor = $diff >= 0 ? 'success' : 'danger';

        $diffDesc = "{$todayOrders} pesanan";
        if ($yesterdayOmzet > 0) {
            $pct = round(($diff / $yesterdayOmzet) * 100);
            $sign = $pct >= 0 ? '+' : '';
            $diffDesc .= " ({$sign}{$pct}% vs kemarin " . Money::rupiah($yesterdayOmzet) . ")";
        } else {
            $diffDesc .= ' (Kemarin ' . Money::rupiah($yesterdayOmzet) . ')';
        }

        $pendingPackCount = Order::query()->where('status', OrderStatus::Paid)->count();
        $pendingPaymentCount = Order::query()->where('status', OrderStatus::PendingPayment)->count();

        $packUrl = OrderResource::getUrl('index', ['activeTab' => 'Perlu dikemas']);
        $payUrl = OrderResource::getUrl('index', ['activeTab' => 'Menunggu bayar']);

        return [
            Stat::make('Penjualan hari ini', Money::rupiah($todayOmzet))
                ->description($diffDesc)
                ->descriptionIcon($trendIcon, IconPosition::Before)
                ->color($trendColor),

            Stat::make('Perlu dikemas', (string) $pendingPackCount)
                ->description('Pesanan sudah dibayar')
                ->descriptionIcon('heroicon-m-archive-box', IconPosition::Before)
                ->color($pendingPackCount > 0 ? 'warning' : 'gray')
                ->url($packUrl),

            Stat::make('Menunggu bayar', (string) $pendingPaymentCount)
                ->description('Menunggu konfirmasi atau transfer')
                ->descriptionIcon('heroicon-m-clock', IconPosition::Before)
                ->color($pendingPaymentCount > 0 ? 'info' : 'gray')
                ->url($payUrl),

            Stat::make('Penjualan bulan ini', Money::rupiah((int) $monthSummary['omzet']))
                ->description((int) $monthSummary['orders_count'] . ' pesanan bulan ini')
                ->descriptionIcon('heroicon-m-calendar', IconPosition::Before)
                ->color('primary'),
        ];
    }
}
