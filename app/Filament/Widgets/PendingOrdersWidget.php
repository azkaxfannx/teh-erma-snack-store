<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Support\Money;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class PendingOrdersWidget extends BaseWidget
{
    protected static ?int $sort = 3;

    protected ?string $pollingInterval = '60s';

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && in_array($user->role, [UserRole::Owner, UserRole::Admin], true);
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pesanan Perlu Dikemas')
            ->query(
                Order::query()
                    ->whereIn('status', [OrderStatus::Paid, OrderStatus::Processing])
                    ->orderBy('paid_at', 'asc')
                    ->orderBy('id', 'asc')
            )
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer_name')
                    ->label('Pelanggan')
                    ->searchable(),

                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                TextColumn::make('paid_at')
                    ->label('Dibayar')
                    ->since()
                    ->sortable(),
            ])
            ->recordUrl(fn (Order $record): string => OrderResource::getUrl('view', ['record' => $record]))
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
