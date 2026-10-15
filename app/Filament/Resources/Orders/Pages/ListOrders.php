<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListOrders extends ListRecords
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Pesanan manual')
                ->visible(fn (): bool => OrderResource::canCreate()),
        ];
    }

    public function getTabs(): array
    {
        return [
            'Semua' => Tab::make('Semua'),
            'Menunggu bayar' => Tab::make('Menunggu bayar')
                ->badge(fn (): int => Order::query()->whereIn('status', [OrderStatus::PendingPayment, OrderStatus::Draft])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [OrderStatus::PendingPayment, OrderStatus::Draft])),
            'Perlu dikemas' => Tab::make('Perlu dikemas')
                ->badge(fn (): int => Order::query()->where('status', OrderStatus::Paid)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', OrderStatus::Paid)),
            'Dikemas' => Tab::make('Dikemas')
                ->badge(fn (): int => Order::query()->where('status', OrderStatus::Processing)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', OrderStatus::Processing)),
            'Dikirim' => Tab::make('Dikirim')
                ->badge(fn (): int => Order::query()->where('status', OrderStatus::Shipped)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', OrderStatus::Shipped)),
            'Selesai' => Tab::make('Selesai')
                ->badge(fn (): int => Order::query()->where('status', OrderStatus::Completed)->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->where('status', OrderStatus::Completed)),
            'Batal dan retur' => Tab::make('Batal dan retur')
                ->badge(fn (): int => Order::query()->whereIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])->count())
                ->modifyQueryUsing(fn (Builder $query): Builder => $query->whereIn('status', [OrderStatus::Cancelled, OrderStatus::Returned])),
        ];
    }
}
