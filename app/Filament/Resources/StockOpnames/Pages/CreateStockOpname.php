<?php

namespace App\Filament\Resources\StockOpnames\Pages;

use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Services\StockOpnameService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateStockOpname extends CreateRecord
{
    protected static string $resource = StockOpnameResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return app(StockOpnameService::class)->createDraft(
            warehouseId: (int) $data['warehouse_id'],
            countedAt: $data['counted_at'],
            notes: $data['notes'] ?? null,
            userId: auth()->id(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return StockOpnameResource::getUrl('edit', ['record' => $this->record]);
    }
}
