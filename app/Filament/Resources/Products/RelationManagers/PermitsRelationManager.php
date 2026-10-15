<?php

namespace App\Filament\Resources\Products\RelationManagers;

use App\Enums\PermitType;
use App\Filament\Resources\Products\ProductResource;
use App\Models\ProductPermit;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PermitsRelationManager extends RelationManager
{
    protected static string $relationship = 'permits';

    protected static ?string $title = 'Izin edar';

    protected static ?string $modelLabel = 'Izin edar';

    protected static ?string $pluralModelLabel = 'Izin edar';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type')
                    ->label('Jenis')
                    ->options(PermitType::class)
                    ->required(),
                TextInput::make('number')
                    ->label('Nomor')
                    ->required()
                    ->maxLength(80),
                DatePicker::make('issued_at')
                    ->label('Terbit'),
                DatePicker::make('expires_at')
                    ->label('Berlaku sampai')
                    ->after('issued_at')
                    ->rules([
                        fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                            $issuedAt = $get('issued_at');
                            if ($value && $issuedAt && strtotime((string) $value) <= strtotime((string) $issuedAt)) {
                                $fail('Tanggal berlaku sampai harus sesudah tanggal terbit.');
                            }
                        },
                    ]),
                FileUpload::make('file')
                    ->label('Dokumen')
                    ->disk('public')
                    ->directory('izin')
                    ->acceptedFileTypes(['application/pdf', 'image/*'])
                    ->maxSize(4096),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('number')
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('number')
                    ->label('Nomor')
                    ->searchable(),
                TextColumn::make('issued_at')
                    ->label('Terbit')
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('expires_at')
                    ->label('Berlaku sampai')
                    ->date('d M Y')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (ProductPermit $record): string => $record->isValid() ? 'Berlaku' : 'Kedaluwarsa')
                    ->color(fn (string $state): string => $state === 'Berlaku' ? 'success' : 'danger'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                CreateAction::make()
                    ->visible(fn (): bool => ProductResource::canCreate()),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (ProductPermit $record): bool => ProductResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (ProductPermit $record): bool => ProductResource::canDelete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => ProductResource::canDeleteAny()),
                ]),
            ]);
    }
}
