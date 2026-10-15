<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Services\PurchaseService;
use Filament\Resources\Pages\CreateRecord;

class CreatePurchase extends CreateRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = app(PurchaseService::class)->generateCode($data['purchased_at'] ?? now()->toDateString());
        $data['status'] = 'draft';
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $subtotal = 0;
        foreach ($this->record->items as $item) {
            $lineTotal = (int) round((float) $item->qty * (float) $item->unit_price);
            if ($item->line_total !== $lineTotal) {
                $item->update(['line_total' => $lineTotal]);
            }
            $subtotal += $lineTotal;
        }

        $total = $subtotal + (int) $this->record->other_cost;
        $paidAmount = (int) $this->record->paid_amount;
        if ($this->record->payment_status === 'paid') {
            $paidAmount = $total;
        } elseif ($this->record->payment_status === 'unpaid') {
            $paidAmount = 0;
        }

        $this->record->update([
            'subtotal' => $subtotal,
            'total' => $total,
            'paid_amount' => $paidAmount,
        ]);
    }

    protected function getRedirectUrl(): string
    {
        return PurchaseResource::getUrl('view', ['record' => $this->record]);
    }
}
