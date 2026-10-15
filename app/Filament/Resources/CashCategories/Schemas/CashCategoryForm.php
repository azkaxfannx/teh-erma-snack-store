<?php

namespace App\Filament\Resources\CashCategories\Schemas;

use App\Models\CashCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CashCategoryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Kategori Kas')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama kategori')
                            ->required()
                            ->maxLength(255)
                            ->disabled(fn (?CashCategory $record): bool => (bool) $record?->is_system)
                            ->helperText(fn (?CashCategory $record): ?string => $record?->is_system ? 'Kategori bawaan sistem tidak dapat diubah namanya.' : null),
                        Select::make('type')
                            ->label('Jenis')
                            ->options([
                                'income' => 'Pemasukan',
                                'expense' => 'Pengeluaran',
                            ])
                            ->required()
                            ->disabled(fn (?CashCategory $record): bool => (bool) $record?->is_system),
                    ]),
            ]);
    }
}
