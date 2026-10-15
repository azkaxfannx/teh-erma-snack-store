<?php

namespace App\Filament\Resources\ResellerApplications;

use App\Enums\ResellerApplicationStatus;
use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\ResellerApplications\Pages\ListResellerApplications;
use App\Filament\Resources\ResellerApplications\Pages\ViewResellerApplication;
use App\Filament\Resources\ResellerApplications\Schemas\ResellerApplicationInfolist;
use App\Filament\Resources\ResellerApplications\Tables\ResellerApplicationsTable;
use App\Models\ResellerApplication;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ResellerApplicationResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = ResellerApplication::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Pendaftaran reseller';

    protected static ?string $pluralModelLabel = 'Pendaftaran reseller';

    protected static ?string $navigationLabel = 'Pendaftaran reseller';

    protected static ?string $recordTitleAttribute = 'name';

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

    public static function getNavigationBadge(): ?string
    {
        $count = ResellerApplication::query()->where('status', ResellerApplicationStatus::New)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function infolist(Schema $schema): Schema
    {
        return ResellerApplicationInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ResellerApplicationsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListResellerApplications::route('/'),
            'view' => ViewResellerApplication::route('/{record}'),
        ];
    }
}
