<?php

namespace App\Filament\Resources\CashAccounts;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\CashAccounts\Pages\CreateCashAccount;
use App\Filament\Resources\CashAccounts\Pages\EditCashAccount;
use App\Filament\Resources\CashAccounts\Pages\ListCashAccounts;
use App\Filament\Resources\CashAccounts\Pages\ViewCashAccount;
use App\Filament\Resources\CashAccounts\RelationManagers\TransactionsRelationManager;
use App\Filament\Resources\CashAccounts\Schemas\CashAccountForm;
use App\Filament\Resources\CashAccounts\Schemas\CashAccountInfolist;
use App\Filament\Resources\CashAccounts\Tables\CashAccountsTable;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

class CashAccountResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = CashAccount::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedWallet;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 1;

    protected static ?string $modelLabel = 'Akun kas';

    protected static ?string $pluralModelLabel = 'Akun kas';

    protected static ?string $navigationLabel = 'Akun kas';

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

        return $record instanceof CashAccount
            && ! CashTransaction::query()
                ->where('cash_account_id', $record->id)
                ->orWhere('counter_account_id', $record->id)
                ->exists();
    }

    public static function form(Schema $schema): Schema
    {
        return CashAccountForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return CashAccountInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return CashAccountsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            TransactionsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCashAccounts::route('/'),
            'create' => CreateCashAccount::route('/create'),
            'view' => ViewCashAccount::route('/{record}'),
            'edit' => EditCashAccount::route('/{record}/edit'),
        ];
    }
}
