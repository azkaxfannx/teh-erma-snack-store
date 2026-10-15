<?php

namespace App\Filament\Resources\Users;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Filament\Resources\Users\Schemas\UserForm;
use App\Filament\Resources\Users\Schemas\UserInfolist;
use App\Filament\Resources\Users\Tables\UsersTable;
use App\Models\User;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class UserResource extends Resource
{
    use HasRoleAccess;

    protected static ?string $model = User::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $modelLabel = 'Pengguna';

    protected static ?string $pluralModelLabel = 'Pengguna';

    protected static ?string $navigationLabel = 'Pengguna';

    protected static ?string $recordTitleAttribute = 'name';

    /** @return list<UserRole> */
    protected static function viewRoles(): array
    {
        return [UserRole::Owner];
    }

    /** @return list<UserRole> */
    protected static function manageRoles(): array
    {
        return [UserRole::Owner];
    }

    public static function canDelete(Model $record): bool
    {
        /** @var User $record */
        $currentUser = auth()->user();

        // Tidak bisa menghapus dirinya sendiri
        if ($currentUser !== null && $currentUser->is($record)) {
            return false;
        }

        // Owner aktif terakhir tidak bisa dihapus
        if ($record->role === UserRole::Owner && $record->is_active) {
            $activeOwnerCount = User::query()
                ->where('role', UserRole::Owner)
                ->where('is_active', true)
                ->count();

            if ($activeOwnerCount <= 1) {
                return false;
            }
        }

        // Cek FK constrained tanpa cascade yang merujuk user (pos_shifts)
        if (DB::table('pos_shifts')->where('user_id', $record->id)->exists()) {
            return false;
        }

        return parent::canDelete($record);
    }

    public static function form(Schema $schema): Schema
    {
        return UserForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return UserInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return UsersTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListUsers::route('/'),
            'create' => CreateUser::route('/create'),
            'view' => ViewUser::route('/{record}'),
            'edit' => EditUser::route('/{record}/edit'),
        ];
    }
}
