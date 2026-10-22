<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\UserRole;
use App\Models\User;
use App\Support\Phone;
use Closure;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi pengguna')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(100),

                        TextInput::make('email')
                            ->label('Email')
                            ->email()
                            ->required()
                            ->maxLength(120)
                            ->unique(table: 'users', column: 'email', ignoreRecord: true),

                        TextInput::make('phone')
                            ->label('Nomor telepon / WhatsApp')
                            ->dehydrateStateUsing(fn (?string $state): ?string => Phone::normalize($state) ?? $state)
                            ->rules([
                                fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                                    if ($value !== null && $value !== '' && Phone::normalize($value) === null) {
                                        $fail('Nomor telepon tidak valid.');
                                    }
                                },
                            ])
                            ->maxLength(30),

                        Select::make('role')
                            ->label('Peran')
                            ->options(UserRole::class)
                            ->required()
                            ->disabled(function (?User $record): bool {
                                if ($record === null) {
                                    return false;
                                }

                                $currentUser = auth()->user();
                                if ($currentUser !== null && $currentUser->is($record)) {
                                    return true;
                                }

                                if ($record->role === UserRole::Owner && $record->is_active) {
                                    $activeOwnerCount = User::query()
                                        ->where('role', UserRole::Owner)
                                        ->where('is_active', true)
                                        ->count();

                                    return $activeOwnerCount <= 1;
                                }

                                return false;
                            })
                            ->helperText('Kasir tidak bisa masuk panel. Kasir memakai app kasir; layar web /kasir hanya bisa dibuka kalau "Kasir lewat web" dinyalakan di Pengaturan Toko.'),

                        Toggle::make('is_active')
                            ->label('Akun aktif')
                            ->default(true)
                            ->disabled(function (?User $record): bool {
                                if ($record === null) {
                                    return false;
                                }

                                $currentUser = auth()->user();
                                if ($currentUser !== null && $currentUser->is($record)) {
                                    return true;
                                }

                                if ($record->role === UserRole::Owner && $record->is_active) {
                                    $activeOwnerCount = User::query()
                                        ->where('role', UserRole::Owner)
                                        ->where('is_active', true)
                                        ->count();

                                    return $activeOwnerCount <= 1;
                                }

                                return false;
                            })
                            ->helperText('Pengguna tidak aktif tidak dapat masuk ke sistem.'),

                        TextInput::make('password')
                            ->label(fn (string $operation): string => $operation === 'create' ? 'Password' : 'Password baru')
                            ->password()
                            ->revealable()
                            ->minLength(10)
                            ->maxLength(255)
                            ->required(fn (string $operation): bool => $operation === 'create')
                            ->dehydrated(fn (?string $state): bool => filled($state))
                            ->helperText(fn (string $operation): ?string => $operation === 'edit' ? 'Kosongkan jika tidak ingin mengubah password.' : 'Minimal 10 karakter.'),
                    ])
                    ->columns(2),
            ]);
    }
}
