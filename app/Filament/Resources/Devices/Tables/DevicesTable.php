<?php

namespace App\Filament\Resources\Devices\Tables;

use App\Filament\Resources\Devices\DeviceResource;
use App\Models\Device;
use App\Services\SoundService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class DevicesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama perangkat')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('connection_status')
                    ->label('Status koneksi')
                    ->badge()
                    ->state(fn (Device $record): string => $record->isOnline() ? 'Online' : 'Terputus')
                    ->color(fn (Device $record): string => $record->isOnline() ? 'success' : 'gray')
                    ->description(fn (Device $record): string => $record->last_seen_at
                        ? 'terakhir '.$record->last_seen_at->diffForHumans()
                        : 'belum pernah tersambung'),
                IconColumn::make('announce_web')
                    ->label('Online')
                    ->boolean(),
                IconColumn::make('announce_qris')
                    ->label('QRIS')
                    ->boolean(),
                IconColumn::make('announce_cash')
                    ->label('Tunai')
                    ->boolean(),
                TextColumn::make('token_hint')
                    ->label('Akhiran token')
                    ->formatStateUsing(fn (?string $state): string => "...{$state}")
                    ->placeholder('-'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (Device $record): bool => DeviceResource::canEdit($record)),
                static::getRegenerateTokenAction(),
                static::getTestSoundAction(),
                DeleteAction::make()
                    ->visible(fn (Device $record): bool => DeviceResource::canDelete($record)),
            ]);
    }

    public static function getRegenerateTokenAction(): Action
    {
        return Action::make('regenerateToken')
            ->label('Buat token baru')
            ->icon(Heroicon::OutlinedKey)
            ->color('warning')
            ->requiresConfirmation()
            ->modalDescription('Token lama langsung tidak berlaku. Perangkat harus dipasang ulang.')
            ->action(function (Device $record): void {
                $token = $record->issueToken();

                Notification::make()
                    ->success()
                    ->persistent()
                    ->title('Token baru berhasil dibuat')
                    ->body("Token baru: {$token}\nAlamat: ".route('soundbox')."\nBuka alamat ini di HP atau tablet yang selalu menyala, tempel token, lalu tekan Tes suara.")
                    ->send();
            });
    }

    public static function getTestSoundAction(): Action
    {
        return Action::make('testSound')
            ->label('Tes suara')
            ->icon(Heroicon::OutlinedSpeakerWave)
            ->color('info')
            ->action(function (): void {
                app(SoundService::class)->test();

                Notification::make()
                    ->success()
                    ->title('Suara tes dikirim. Soundbox yang online berbunyi dalam beberapa detik.')
                    ->send();
            });
    }
}
