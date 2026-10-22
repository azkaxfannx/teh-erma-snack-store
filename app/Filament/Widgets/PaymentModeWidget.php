<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Services\Midtrans\MidtransClient;
use Filament\Support\Enums\IconPosition;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

/**
 * Status pembayaran online di dashboard, HANYA saat ada yang perlu diperhatikan: masih mode uji (sandbox) atau
 * konfigurasi key janggal. Begitu production aktif dan key cocok, widget ini hilang sendiri.
 */
class PaymentModeWidget extends BaseWidget
{
    protected static ?int $sort = 0;

    public static function canView(): bool
    {
        $user = auth()->user();
        if ($user === null || ! $user->is_active || ! in_array($user->role, [UserRole::Owner, UserRole::Admin], true)) {
            return false;
        }

        $midtrans = app(MidtransClient::class);

        return ! $midtrans->isProduction() || $midtrans->configProblem() !== null;
    }

    protected function getStats(): array
    {
        $midtrans = app(MidtransClient::class);
        $masalah = $midtrans->configProblem();

        return [
            Stat::make('Pembayaran online', $midtrans->isProduction() ? 'Production' : 'Mode uji (sandbox)')
                ->description($masalah ?? 'Pembeli belum bisa bayar sungguhan. Halaman checkout mengarahkan pembeli ke WhatsApp sampai key production dipasang.')
                ->descriptionIcon('heroicon-m-exclamation-triangle', IconPosition::Before)
                ->color($masalah !== null ? 'danger' : 'warning'),
        ];
    }
}
