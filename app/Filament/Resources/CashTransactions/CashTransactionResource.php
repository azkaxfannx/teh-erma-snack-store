<?php

namespace App\Filament\Resources\CashTransactions;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\CashTransactions\Pages\CreateCashTransaction;
use App\Filament\Resources\CashTransactions\Pages\EditCashTransaction;
use App\Filament\Resources\CashTransactions\Pages\ListCashTransactions;
use App\Filament\Resources\CashTransactions\Pages\ViewCashTransaction;
use App\Filament\Resources\CashTransactions\Schemas\CashTransactionForm;
use App\Filament\Resources\CashTransactions\Schemas\CashTransactionInfolist;
use App\Filament\Resources\CashTransactions\Tables\CashTransactionsTable;
use App\Models\CashTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CashTransactionResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = CashTransaction::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBanknotes;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Buku kas';

    protected static ?string $pluralModelLabel = 'Buku kas';

    protected static ?string $navigationLabel = 'Buku kas';

    protected static ?string $recordTitleAttribute = 'description';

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
        if (! static::currentUserHas(static::manageRoles())) {
            return false;
        }

        return $record instanceof CashTransaction && ! $record->isAutomatic();
    }

    public static function canDelete(Model $record): bool
    {
        if (! static::canDeleteAny()) {
            return false;
        }

        return $record instanceof CashTransaction && ! $record->isAutomatic();
    }

    public static function form(Schema $schema): Schema
    {
        return CashTransactionForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CashTransactionInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CashTransactionsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCashTransactions::route('/'),
            'create' => CreateCashTransaction::route('/create'),
            'view' => ViewCashTransaction::route('/{record}'),
            'edit' => EditCashTransaction::route('/{record}/edit'),
        ];
    }
}
