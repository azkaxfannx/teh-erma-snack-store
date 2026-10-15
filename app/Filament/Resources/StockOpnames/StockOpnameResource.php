<?php

namespace App\Filament\Resources\StockOpnames;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\StockOpnames\Pages\CreateStockOpname;
use App\Filament\Resources\StockOpnames\Pages\EditStockOpname;
use App\Filament\Resources\StockOpnames\Pages\ListStockOpnames;
use App\Filament\Resources\StockOpnames\Pages\ViewStockOpname;
use App\Filament\Resources\StockOpnames\Schemas\StockOpnameForm;
use App\Filament\Resources\StockOpnames\Schemas\StockOpnameInfolist;
use App\Filament\Resources\StockOpnames\Tables\StockOpnamesTable;
use App\Models\StockOpname;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class StockOpnameResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = StockOpname::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentCheck;

    protected static string|\UnitEnum|null $navigationGroup = 'Stok';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Stock opname';

    protected static ?string $pluralModelLabel = 'Stock opname';

    protected static ?string $navigationLabel = 'Stock opname';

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
        $user = auth()->user();
        if (! $user || ! in_array($user->role, [UserRole::Owner, UserRole::Admin], true)) {
            return false;
        }

        return $record instanceof StockOpname && ! $record->isPosted();
    }

    public static function canDeleteAny(): bool
    {
        $user = auth()->user();

        return $user !== null && in_array($user->role, [UserRole::Owner, UserRole::Admin], true);
    }

    public static function canEdit(Model $record): bool
    {
        if ($record instanceof StockOpname && $record->isPosted()) {
            return false;
        }

        return static::currentUserHas(static::manageRoles());
    }

    public static function form(Schema $schema): Schema
    {
        return StockOpnameForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return StockOpnameInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return StockOpnamesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStockOpnames::route('/'),
            'create' => CreateStockOpname::route('/create'),
            'view' => ViewStockOpname::route('/{record}'),
            'edit' => EditStockOpname::route('/{record}/edit'),
        ];
    }
}
