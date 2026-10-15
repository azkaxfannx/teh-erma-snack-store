<?php

namespace App\Filament\Resources\ResellerApplications\Pages;

use App\Filament\Resources\ResellerApplications\ResellerApplicationResource;
use Filament\Resources\Pages\ListRecords;

class ListResellerApplications extends ListRecords
{
    protected static string $resource = ResellerApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Tanpa create
        ];
    }
}
