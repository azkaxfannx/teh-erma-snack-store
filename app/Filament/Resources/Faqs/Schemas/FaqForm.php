<?php

namespace App\Filament\Resources\Faqs\Schemas;

use Filament\Forms\Components\RichEditor;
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
                        // HTML seperti isi halaman (jawaban bawaan memuat tautan ke halaman kebijakan); dulu Textarea
                        // sementara isinya HTML, sehingga halaman FAQ menampilkan tag <p> mentah
                        RichEditor::make('answer')
                            ->label('Jawaban')
                            ->required()
                            ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'undo', 'redo'])
                            ->columnSpanFull()
                            ->helperText('Token yang dapat dipakai: {nama_toko}, {alamat}, {whatsapp}, {email}, {waktu_proses}, {batas_retur}, {cara_bayar}'),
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
