<?php

namespace App\Filament\Concerns;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Model;

/**
 * Hak akses resource panel per peran. Resource cukup meng-override viewRoles() dan/atau manageRoles().
 * Bawaan: pemilik dan admin boleh melihat dan mengubah. Peran kasir tidak pernah masuk panel (User::canAccessPanel).
 *
 * Catatan Filament v5 (skill filament-panel-multi-peran): tanpa Policy, canEdit/canCreate selalu true, jadi
 * penjaganya di sini; tombol Create/Edit/Delete tidak menyembunyikan dirinya sendiri, pasang ->visible() memakai
 * canCreate()/canEdit()/canDelete() milik resource.
 */
trait HasRoleAccess
{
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

    public static function canAccess(): bool
    {
        return static::currentUserHas(static::viewRoles());
    }

    public static function canViewAny(): bool
    {
        return static::currentUserHas(static::viewRoles());
    }

    public static function canView(Model $record): bool
    {
        return static::currentUserHas(static::viewRoles());
    }

    public static function canCreate(): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    public static function canEdit(Model $record): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    public static function canDelete(Model $record): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    public static function canDeleteAny(): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    /** @param list<UserRole> $roles */
    protected static function currentUserHas(array $roles): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && in_array($user->role, $roles, true);
    }
}
