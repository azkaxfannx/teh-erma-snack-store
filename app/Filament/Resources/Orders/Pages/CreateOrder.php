<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Order;
use App\Services\OrderService;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateOrder extends CreateRecord
{
    protected static string $resource = OrderResource::class;

    protected static ?string $title = 'Pesanan manual';

    protected function handleRecordCreation(array $data): Model
    {
        $cart = [];
        foreach ($data['items'] ?? [] as $item) {
            $productId = (int) ($item['product_id'] ?? 0);
            $qty = (int) ($item['qty'] ?? 0);
            if ($productId > 0 && $qty > 0) {
                $cart[$productId] = ($cart[$productId] ?? 0) + $qty;
            }
        }

        if (isset($data['channel']) && $data['channel'] instanceof \BackedEnum) {
            $data['channel'] = $data['channel']->value;
        }
        if (isset($data['fulfillment']) && $data['fulfillment'] instanceof \BackedEnum) {
            $data['fulfillment'] = $data['fulfillment']->value;
        }

        try {
            return app(OrderService::class)->createManual($cart, $data, auth()->id());
        } catch (CheckoutException|InsufficientStockException $e) {
            Notification::make()
                ->danger()
                ->title($e->getMessage())
                ->send();

            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return OrderResource::getUrl('view', ['record' => $this->record]);
    }

    protected function getCreatedNotification(): ?Notification
    {
        return Notification::make()
            ->success()
            ->title("Pesanan {$this->record->code} dibuat. Stok sudah direservasi.");
    }
}
