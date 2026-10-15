<?php

namespace App\Filament\Resources\Materials\RelationManagers;

use App\Filament\Resources\Materials\MaterialResource;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class UnitsRelationManager extends RelationManager
{
    protected static string $relationship = 'units';

    protected static ?string $title = 'Satuan beli';

    protected static ?string $modelLabel = 'Satuan beli';

    protected static ?string $pluralModelLabel = 'Satuan beli';

    public function form(Schema $schema): Schema
    {
        $material = $this->getOwnerRecord();

        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama satuan beli')
                    ->required()
                    ->maxLength(30)
                    ->placeholder('Contoh: karung, kg, bal, pak'),
                TextInput::make('factor')
                    ->label('Isi dalam satuan pakai')
                    ->helperText("Berapa {$material->unit} isi dalam 1 satuan beli ini. Harus lebih dari 0.")
                    ->numeric()
                    ->minValue(0.001)
                    ->required(),
            ]);
    }

    public function table(Table $table): Table
    {
        $material = $this->getOwnerRecord();

        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label('Satuan beli')
                    ->searchable(),
                TextColumn::make('factor')
                    ->label('Isi per satuan beli')
                    ->formatStateUsing(fn ($state): string =>
                        (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . $material->unit
                    ),
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => MaterialResource::canCreate()),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (): bool => MaterialResource::canCreate()),
                DeleteAction::make()
                    ->visible(fn (): bool => MaterialResource::canCreate()),
            ]);
    }
}
