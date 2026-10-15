<?php

namespace App\Filament\Resources\ResellerApplications\Pages;

use App\Filament\Resources\ResellerApplications\ResellerApplicationResource;
use App\Filament\Resources\ResellerApplications\Tables\ResellerApplicationsTable;
use Filament\Resources\Pages\ViewRecord;

class ViewResellerApplication extends ViewRecord
{
    protected static string $resource = ResellerApplicationResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ResellerApplicationsTable::getMarkContactedAction(),
            ResellerApplicationsTable::getApproveAction(),
            ResellerApplicationsTable::getRejectAction(),
            ResellerApplicationsTable::getNotesAction(),
        ];
    }
}
