<?php

namespace App\Filament\Resources\CashCategories;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\CashCategories\Pages\CreateCashCategory;
use App\Filament\Resources\CashCategories\Pages\EditCashCategory;
use App\Filament\Resources\CashCategories\Pages\ListCashCategories;
use App\Filament\Resources\CashCategories\Schemas\CashCategoryForm;
use App\Filament\Resources\CashCategories\Tables\CashCategoriesTable;
use App\Models\CashCategory;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CashCategoryResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = CashCategory::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Kategori kas';

    protected static ?string $pluralModelLabel = 'Kategori kas';

    protected static ?string $navigationLabel = 'Kategori kas';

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

    public static function canDelete(Model $record): bool
    {
        if (! static::canDeleteAny()) {
            return false;
        }

        return $record instanceof CashCategory
            && ! $record->is_system
            && ! $record->isUsed();
    }

    public static function form(Schema $schema): Schema
    {
        return CashCategoryForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CashCategoriesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCashCategories::route('/'),
            'create' => CreateCashCategory::route('/create'),
            'edit' => EditCashCategory::route('/{record}/edit'),
        ];
    }
}
