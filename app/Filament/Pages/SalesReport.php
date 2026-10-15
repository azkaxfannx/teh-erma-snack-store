<?php

namespace App\Filament\Pages;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Services\SalesReportService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;
use UnitEnum;

class SalesReport extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 4;

    protected static ?string $title = 'Laporan Penjualan';

    protected static ?string $navigationLabel = 'Laporan Penjualan';

    protected string $view = 'filament.pages.sales-report';

    public ?string $from = null;

    public ?string $until = null;

    public ?string $channel = null;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && in_array($user->role, [UserRole::Owner, UserRole::Admin], true);
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->from = now()->startOfMonth()->toDateString();
        $this->until = now()->toDateString();
        $this->channel = null;
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('downloadCsv')
                ->label('Download CSV')
                ->icon(Heroicon::OutlinedArrowDownTray)
                ->action(fn () => $this->exportCsv()),
        ];
    }

    /**
     * @return array<string, int|float>
     */
    public function getSummaryProperty(): array
    {
        $from = Carbon::parse($this->from ?: now()->startOfMonth());
        $until = Carbon::parse($this->until ?: now());

        return app(SalesReportService::class)->summary($from, $until, $this->channel);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getProductsProperty(): Collection
    {
        $from = Carbon::parse($this->from ?: now()->startOfMonth());
        $until = Carbon::parse($this->until ?: now());

        return app(SalesReportService::class)->byProduct($from, $until, $this->channel);
    }

    /**
     * @return Collection<int, array<string, mixed>>
     */
    public function getChannelsProperty(): Collection
    {
        $from = Carbon::parse($this->from ?: now()->startOfMonth());
        $until = Carbon::parse($this->until ?: now());

        return app(SalesReportService::class)->byChannel($from, $until, $this->channel);
    }

    /**
     * Download CSV daftar pesanan dalam rentang yang dipilih.
     */
    public function exportCsv(): StreamedResponse
    {
        abort_unless(static::canAccess(), 403);

        $from = Carbon::parse($this->from ?: now()->startOfMonth());
        $until = Carbon::parse($this->until ?: now());
        $channel = $this->channel;

        $filename = sprintf('penjualan-%s-%s.csv', $from->toDateString(), $until->toDateString());

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        return response()->streamDownload(function () use ($from, $until, $channel): void {
            $output = fopen('php://output', 'w');

            // BOM UTF-8 untuk Excel
            fwrite($output, "\xEF\xBB\xBF");

            // Header CSV pemisah titik koma
            fputcsv($output, [
                'Kode',
                'Tanggal Bayar',
                'Saluran',
                'Pelanggan',
                'Subtotal',
                'Diskon',
                'Ongkir',
                'Total',
                'Status',
            ], ';');

            $query = app(SalesReportService::class)
                ->ordersQuery($from, $until, $channel)
                ->orderBy('paid_at', 'asc');

            foreach ($query->cursor() as $order) {
                fputcsv($output, [
                    $order->code,
                    $order->paid_at ? Carbon::parse($order->paid_at)->setTimezone(config('app.timezone', 'Asia/Jakarta'))->format('Y-m-d H:i') : '-',
                    $order->channel instanceof OrderChannel ? $order->channel->getLabel() : (string) $order->channel,
                    $order->customer_name,
                    $order->subtotal,
                    $order->discount,
                    $order->shipping_cost,
                    $order->total,
                    $order->status instanceof OrderStatus ? $order->status->getLabel() : (string) $order->status,
                ], ';');
            }

            fclose($output);
        }, $filename, $headers);
    }

    public function downloadCsv(): StreamedResponse
    {
        return $this->exportCsv();
    }
}
