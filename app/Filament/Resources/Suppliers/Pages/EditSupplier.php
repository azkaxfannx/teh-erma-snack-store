<?php

namespace App\Filament\Resources\Suppliers\Pages;

use App\Filament\Resources\Suppliers\SupplierResource;
use App\Models\Supplier;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditSupplier extends EditRecord
{
    protected static string $resource = SupplierResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (Supplier $record): bool => SupplierResource::canDelete($record) && $record->purchases()->doesntExist())
                ->before(function (DeleteAction $action, Supplier $record): void {
                    if ($record->purchases()->exists()) {
                        $action->cancel();
                    }
                }),
        ];
    }
}
