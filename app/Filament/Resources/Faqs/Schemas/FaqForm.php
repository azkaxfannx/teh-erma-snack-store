<?php

namespace App\Filament\Resources\Faqs\Schemas;

use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class FaqForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Pertanyaan dan jawaban')
                    ->schema([
                        TextInput::make('question')
                            ->label('Pertanyaan')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),
                        Textarea::make('answer')
                            ->label('Jawaban')
                            ->required()
                            ->rows(5)
                            ->columnSpanFull()
                            ->helperText('Token yang dapat dipakai: {nama_toko}, {alamat}, {whatsapp}, {email}, {waktu_proses}'),
                        TextInput::make('group')
                            ->label('Kelompok FAQ')
                            ->placeholder('Contoh: Pemesanan, Pengiriman, Produk')
                            ->maxLength(100),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Terbitkan')
                            ->default(true),
                    ])
                    ->columns(2),
            ]);
    }
}
