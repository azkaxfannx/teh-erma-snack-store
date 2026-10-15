<?php

namespace App\Filament\Resources\Materials\RelationManagers;

use App\Models\MaterialMovement;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class MovementsRelationManager extends RelationManager
{
    protected static string $relationship = 'movements';

    protected static ?string $title = 'Riwayat';

    protected static ?string $modelLabel = 'Riwayat mutasi';

    protected static ?string $pluralModelLabel = 'Riwayat mutasi';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        $material = $this->getOwnerRecord();

        return $table
            ->recordTitleAttribute('note')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Tipe')
                    ->badge(),
                TextColumn::make('qty_change')
                    ->label('Perubahan')
                    ->formatStateUsing(fn ($state): string =>
                        ((float) $state > 0 ? '+' : '') . (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . $material->unit
                    )
                    ->color(fn ($state): string => (float) $state >= 0 ? 'success' : 'danger'),
                TextColumn::make('unit_cost')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state): string =>
                        $state !== null ? 'Rp' . number_format((float) $state, 2, ',', '.') : '-'
                    ),
                TextColumn::make('stock_after')
                    ->label('Stok sesudah')
                    ->formatStateUsing(fn ($state): string =>
                        (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . $material->unit
                    ),
                TextColumn::make('avg_cost_after')
                    ->label('Rata-rata sesudah')
                    ->formatStateUsing(fn ($state): string =>
                        'Rp' . number_format((float) $state, 2, ',', '.')
                    ),
                TextColumn::make('note')
                    ->label('Catatan')
                    ->placeholder('-'),
                TextColumn::make('user.name')
                    ->label('Oleh')
                    ->default('-'),
            ])
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
