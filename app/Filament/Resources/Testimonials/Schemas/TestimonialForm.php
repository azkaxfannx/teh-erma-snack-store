<?php

namespace App\Filament\Resources\Testimonials\Schemas;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class TestimonialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Data testimoni')
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama pembeli')
                            ->required()
                            ->maxLength(100),
                        TextInput::make('city')
                            ->label('Kota pembeli')
                            ->maxLength(100),
                        Textarea::make('body')
                            ->label('Isi testimoni')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),
                        Select::make('rating')
                            ->label('Rating bintang')
                            ->options([
                                1 => '1 Bintang',
                                2 => '2 Bintang',
                                3 => '3 Bintang',
                                4 => '4 Bintang',
                                5 => '5 Bintang',
                            ])
                            ->placeholder('Tanpa rating'),
                        TextInput::make('source')
                            ->label('Sumber testimoni')
                            ->placeholder('Contoh: WhatsApp, Shopee, Tokopedia, Google Review')
                            ->maxLength(100),
                        FileUpload::make('photo')
                            ->label('Foto testimoni / bukti chat')
                            ->disk('public')
                            ->directory('testimoni')
                            ->image()
                            ->imageEditor()
                            ->maxSize(4096)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Publikasi')
                    ->schema([
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Terbitkan di website')
                            ->default(false)
                            ->helperText('Tampilkan hanya testimoni asli dari pembeli, dan minta izin mereka dulu.'),
                    ])
                    ->columns(2),
            ]);
    }
}
