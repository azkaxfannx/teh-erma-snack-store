<?php

namespace App\Filament\Resources\Purchases;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Purchases\Pages\CreatePurchase;
use App\Filament\Resources\Purchases\Pages\EditPurchase;
use App\Filament\Resources\Purchases\Pages\ListPurchases;
use App\Filament\Resources\Purchases\Pages\ViewPurchase;
use App\Filament\Resources\Purchases\Schemas\PurchaseForm;
use App\Filament\Resources\Purchases\Schemas\PurchaseInfolist;
use App\Filament\Resources\Purchases\Tables\PurchasesTable;
use App\Models\Purchase;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class PurchaseResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = Purchase::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingCart;

    protected static string|\UnitEnum|null $navigationGroup = 'Produksi';

    protected static ?int $navigationSort = 4;

    protected static ?string $modelLabel = 'Belanja';

    protected static ?string $pluralModelLabel = 'Belanja';

    protected static ?string $navigationLabel = 'Belanja';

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

        return $record instanceof Purchase && ! $record->isPosted();
    }

    public static function canDeleteAny(): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    public static function canEdit(Model $record): bool
    {
        if ($record instanceof Purchase && $record->isPosted()) {
            return false;
        }

        return static::currentUserHas(static::manageRoles());
    }

    public static function form(Schema $schema): Schema
    {
        return PurchaseForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return PurchaseInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PurchasesTable::configure($table);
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
            'index' => ListPurchases::route('/'),
            'create' => CreatePurchase::route('/create'),
            'view' => ViewPurchase::route('/{record}') ,
            'edit' => EditPurchase::route('/{record}/edit'),
        ];
    }
}
