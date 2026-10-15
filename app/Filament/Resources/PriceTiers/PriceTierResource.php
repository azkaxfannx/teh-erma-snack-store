<?php

namespace App\Filament\Resources\PriceTiers;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\PriceTiers\Pages\CreatePriceTier;
use App\Filament\Resources\PriceTiers\Pages\EditPriceTier;
use App\Filament\Resources\PriceTiers\Pages\ListPriceTiers;
use App\Filament\Resources\PriceTiers\Schemas\PriceTierForm;
use App\Filament\Resources\PriceTiers\Tables\PriceTiersTable;
use App\Models\PriceTier;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class PriceTierResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = PriceTier::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|\UnitEnum|null $navigationGroup = 'Katalog';

    protected static ?int $navigationSort = 3;

    protected static ?string $modelLabel = 'Harga reseller';

    protected static ?string $pluralModelLabel = 'Harga reseller';

    protected static ?string $navigationLabel = 'Harga reseller';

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

    public static function form(Schema $schema): Schema
    {
        return PriceTierForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return PriceTiersTable::configure($table);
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
            'index' => ListPriceTiers::route('/'),
            'create' => CreatePriceTier::route('/create'),
            'edit' => EditPriceTier::route('/{record}/edit'),
        ];
    }
}
