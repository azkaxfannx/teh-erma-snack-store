<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Services\SalesReportService;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Carbon;

class SalesChartWidget extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Penjualan 30 hari terakhir';

    protected ?string $maxHeight = '300px';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && in_array($user->role, [UserRole::Owner, UserRole::Admin], true);
    }

    protected function getData(): array
    {
        /** @var SalesReportService $service */
        $service = app(SalesReportService::class);

        $from = now()->subDays(29)->startOfDay();
        $until = now()->endOfDay();

        $daily = $service->daily($from, $until);

        $labels = [];
        $data = [];

        foreach ($daily as $date => $omzet) {
            $labels[] = Carbon::parse($date)->translatedFormat('d M');
            $data[] = $omzet;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Omzet (Rp)',
                    'data' => $data,
                    'fill' => 'start',
                    'borderColor' => '#602A78',
                    'backgroundColor' => 'rgba(96, 42, 120, 0.1)',
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
