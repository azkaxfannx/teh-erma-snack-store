<?php

namespace App\Filament\Resources\Customers\Pages;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCustomer extends EditRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (Customer $record): bool => CustomerResource::canDelete($record) && CustomerResource::canDeleteRecord($record))
                ->before(function (DeleteAction $action, Customer $record): void {
                    if (! CustomerResource::canDeleteRecord($record)) {
                        $action->cancel();
                    }
                }),
        ];
    }
}
