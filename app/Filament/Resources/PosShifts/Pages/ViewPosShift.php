<?php

namespace App\Filament\Resources\PosShifts\Pages;

use App\Filament\Resources\PosShifts\PosShiftResource;
use App\Filament\Resources\PosShifts\Tables\PosShiftsTable;
use Filament\Resources\Pages\ViewRecord;

class ViewPosShift extends ViewRecord
{
    protected static string $resource = PosShiftResource::class;

    protected function getHeaderActions(): array
    {
        return [
            PosShiftsTable::getCloseShiftAction(),
        ];
    }
}
