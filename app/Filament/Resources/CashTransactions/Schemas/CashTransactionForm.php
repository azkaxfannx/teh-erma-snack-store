<?php

namespace App\Filament\Resources\CashTransactions\Schemas;

use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class CashTransactionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Sumber Otomatis')
                    ->visible(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic())
                    ->schema([
                        Placeholder::make('source_info')
                            ->label('Sumber')
                            ->content(fn (?CashTransaction $record): string => $record?->sourceLabel() ?? '-'),
                        Placeholder::make('notice')
                            ->label('Perhatian')
                            ->content('Transaksi yang dibuat otomatis dari pembayaran, belanja, atau titip jual tidak dapat diedit atau dihapus.'),
                    ]),

                Section::make('Informasi Transaksi')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('type')
                                ->label('Jenis')
                                ->options([
                                    'in' => 'Masuk',
                                    'out' => 'Keluar',
                                    'transfer' => 'Pindah antar akun',
                                ])
                                ->required()
                                ->live()
                                ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                            DatePicker::make('occurred_at')
                                ->label('Tanggal')
                                ->default(now()->toDateString())
                                ->required()
                                ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                            Select::make('cash_account_id')
                                ->label('Akun')
                                ->options(fn () => CashAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->required()
                                ->searchable()
                                ->live()
                                ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                            Select::make('counter_account_id')
                                ->label('Ke akun')
                                ->options(fn (Get $get) => CashAccount::query()
                                    ->where('is_active', true)
                                    ->when($get('cash_account_id'), fn ($q, $accId) => $q->where('id', '!=', $accId))
                                    ->orderBy('name')
                                    ->pluck('name', 'id'))
                                ->visible(fn (Get $get): bool => $get('type') === 'transfer')
                                ->required(fn (Get $get): bool => $get('type') === 'transfer')
                                ->different('cash_account_id')
                                ->searchable()
                                ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                            Select::make('cash_category_id')
                                ->label('Kategori')
                                ->options(fn (Get $get) => CashCategory::query()
                                    ->when($get('type') === 'in', fn ($q) => $q->where('type', 'income'))
                                    ->when($get('type') === 'out', fn ($q) => $q->where('type', 'expense'))
                                    ->orderBy('name')
                                    ->pluck('name', 'id'))
                                ->visible(fn (Get $get): bool => in_array($get('type'), ['in', 'out'], true))
                                ->required(fn (Get $get): bool => in_array($get('type'), ['in', 'out'], true))
                                ->searchable()
                                ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                            TextInput::make('amount')
                                ->label('Jumlah')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->prefix('Rp')
                                ->required()
                                ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                        ]),
                        TextInput::make('description')
                            ->label('Deskripsi')
                            ->maxLength(255)
                            ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                        Toggle::make('is_owner_draw')
                            ->label('Prive, uang usaha dipakai pribadi')
                            ->visible(fn (Get $get): bool => $get('type') === 'out')
                            ->default(false)
                            ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                        FileUpload::make('proof')
                            ->label('Bukti')
                            ->disk('public')
                            ->directory('bukti-kas')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(4096)
                            ->disabled(fn (?CashTransaction $record): bool => (bool) $record?->isAutomatic()),
                    ]),
            ]);
    }
}
