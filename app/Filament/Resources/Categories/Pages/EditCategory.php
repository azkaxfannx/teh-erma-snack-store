<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditCategory extends EditRecord
{
    protected static string $resource = CategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (Category $record): bool => CategoryResource::canDelete($record) && $record->products()->doesntExist())
                ->before(function (DeleteAction $action, Category $record): void {
                    if ($record->products()->exists()) {
                        $action->cancel();
                    }
                }),
        ];
    }
}
