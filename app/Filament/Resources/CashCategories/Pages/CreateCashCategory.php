<?php

namespace App\Filament\Resources\CashCategories\Pages;

use App\Filament\Resources\CashCategories\CashCategoryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCashCategory extends CreateRecord
{
    protected static string $resource = CashCategoryResource::class;

    protected function getRedirectUrl(): string
    {
        return CashCategoryResource::getUrl('index');
    }
}
