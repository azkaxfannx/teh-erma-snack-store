<?php

namespace App\Filament\Resources\Pages\Schemas;

use App\Models\Page;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class PageForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Konten halaman')
                    ->schema([
                        TextInput::make('title')
                            ->label('Judul')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set, ?Page $record): void {
                                if ($operation === 'create' || ($record && ! in_array($record->slug, Page::FIXED_SLUGS, true))) {
                                    $set('slug', Str::slug($state ?? ''));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(table: 'pages', column: 'slug', ignoreRecord: true)
                            ->disabled(fn (?Page $record): bool => $record !== null && in_array($record->slug, Page::FIXED_SLUGS, true))
                            ->dehydrated(fn (?Page $record): bool => ! ($record !== null && in_array($record->slug, Page::FIXED_SLUGS, true)))
                            ->helperText(fn (?Page $record): ?string => $record !== null && in_array($record->slug, Page::FIXED_SLUGS, true) ? 'Halaman tetap tidak dapat diubah alamat slug-nya.' : null),
                        Textarea::make('excerpt')
                            ->label('Ringkasan')
                            ->rows(3)
                            ->columnSpanFull(),
                        RichEditor::make('body')
                            ->label('Isi halaman')
                            ->required()
                            ->columnSpanFull()
                            ->helperText('Token yang dapat dipakai: {nama_toko}, {alamat}, {whatsapp}, {email}, {waktu_proses}, {batas_retur}, {cara_bayar}'),
                    ])
                    ->columns(2),

                Section::make('Pengaturan publikasi dan SEO')
                    ->schema([
                        TextInput::make('meta_description')
                            ->label('Meta deskripsi')
                            ->maxLength(320)
                            ->helperText('Teks di bawah judul di hasil Google. Idealnya 50 sampai 160 karakter; lebih dari itu dipotong di batas kata, dan kalau kosong dirangkai dari ringkasan dan isi halaman.')
                            ->columnSpanFull(),
                        Select::make('footer_group')
                            ->label('Grup footer')
                            ->options([
                                'info' => 'Info',
                                'legal' => 'Legal',
                            ])
                            ->placeholder('Tidak tampil di footer'),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->integer()
                            ->default(0)
                            ->required(),
                        Toggle::make('is_published')
                            ->label('Terbitkan')
                            ->default(true)
                            ->disabled(fn (?Page $record): bool => $record !== null && in_array($record->slug, Page::FIXED_SLUGS, true))
                            ->dehydrated(fn (?Page $record): bool => ! ($record !== null && in_array($record->slug, Page::FIXED_SLUGS, true)))
                            ->helperText(fn (?Page $record): ?string => $record !== null && in_array($record->slug, Page::FIXED_SLUGS, true) ? 'Halaman tetap wajib terbit karena diperiksa oleh payment gateway.' : null),
                    ])
                    ->columns(2),
            ]);
    }
}
