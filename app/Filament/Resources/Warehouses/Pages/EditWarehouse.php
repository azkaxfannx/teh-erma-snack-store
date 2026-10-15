<?php

namespace App\Filament\Resources\Warehouses\Pages;

use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Models\Warehouse;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditWarehouse extends EditRecord
{
    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (Warehouse $record): bool => WarehouseResource::canDelete($record) && WarehouseResource::canDeleteRecord($record))
                ->before(function (DeleteAction $action, Warehouse $record): void {
                    if (! WarehouseResource::canDeleteRecord($record)) {
                        $action->cancel();
                    }
                }),
        ];
    }
}
