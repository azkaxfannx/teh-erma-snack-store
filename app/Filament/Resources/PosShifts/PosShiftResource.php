<?php

namespace App\Filament\Resources\PosShifts;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\PosShifts\Pages\ListPosShifts;
use App\Filament\Resources\PosShifts\Pages\ViewPosShift;
use App\Filament\Resources\PosShifts\RelationManagers\OrdersRelationManager;
use App\Filament\Resources\PosShifts\Schemas\PosShiftInfolist;
use App\Filament\Resources\PosShifts\Tables\PosShiftsTable;
use App\Models\PosShift;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PosShiftResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = PosShift::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalculator;

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 5;

    protected static ?string $modelLabel = 'Shift kasir';

    protected static ?string $pluralModelLabel = 'Shift kasir';

    protected static ?string $navigationLabel = 'Shift kasir';

    protected static ?string $recordTitleAttribute = 'id';

    /** @return list<UserRole> */
    protected static function viewRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    /** @return list<UserRole> */
    protected static function manageRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function infolist(Schema $schema): Schema
    {
        return PosShiftInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PosShiftsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            OrdersRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosShifts::route('/'),
            'view' => ViewPosShift::route('/{record}'),
        ];
    }
}
