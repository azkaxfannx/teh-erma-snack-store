<?php

namespace App\Filament\Resources\Productions;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Productions\Pages\CreateProduction;
use App\Filament\Resources\Productions\Pages\EditProduction;
use App\Filament\Resources\Productions\Pages\ListProductions;
use App\Filament\Resources\Productions\Pages\ViewProduction;
use App\Filament\Resources\Productions\Schemas\ProductionForm;
use App\Filament\Resources\Productions\Schemas\ProductionInfolist;
use App\Filament\Resources\Productions\Tables\ProductionsTable;
use App\Models\Production;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class ProductionResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = Production::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFire;

    protected static string|\UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Produksi';

    protected static ?string $pluralModelLabel = 'Produksi';

    protected static ?string $navigationLabel = 'Produksi';

    protected static ?string $recordTitleAttribute = 'code';

    /** @return list<UserRole> */
    protected static function viewRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin, UserRole::Produksi];
    }

    /** @return list<UserRole> */
    protected static function manageRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin, UserRole::Produksi];
    }

    public static function canDelete(Model $record): bool
    {
        if (! static::currentUserHas(static::manageRoles())) {
            return false;
        }

        return $record instanceof Production && ! $record->isPosted();
    }

    public static function canDeleteAny(): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    public static function canEdit(Model $record): bool
    {
        if ($record instanceof Production && $record->isPosted()) {
            return false;
        }

        return static::currentUserHas(static::manageRoles());
    }

    public static function form(Schema $schema): Schema
    {
        return ProductionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return ProductionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ProductionsTable::configure($table);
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
            'index' => ListProductions::route('/'),
            'create' => CreateProduction::route('/create'),
            'view' => ViewProduction::route('/{record}'),
            'edit' => EditProduction::route('/{record}/edit'),
        ];
    }
}
