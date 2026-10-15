<?php

namespace App\Filament\Resources\Consignments;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Consignments\Pages\CreateConsignment;
use App\Filament\Resources\Consignments\Pages\ListConsignments;
use App\Filament\Resources\Consignments\Pages\ViewConsignment;
use App\Filament\Resources\Consignments\Schemas\ConsignmentForm;
use App\Filament\Resources\Consignments\Schemas\ConsignmentInfolist;
use App\Filament\Resources\Consignments\Tables\ConsignmentsTable;
use App\Models\Consignment;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ConsignmentResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = Consignment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 6;

    protected static ?string $modelLabel = 'Titip jual';

    protected static ?string $pluralModelLabel = 'Titip jual';

    protected static ?string $navigationLabel = 'Titip jual';

    protected static ?string $recordTitleAttribute = 'code';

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

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return ConsignmentForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ConsignmentInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ConsignmentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListConsignments::route('/'),
            'create' => CreateConsignment::route('/create'),
            'view' => ViewConsignment::route('/{record}'),
        ];
    }
}
