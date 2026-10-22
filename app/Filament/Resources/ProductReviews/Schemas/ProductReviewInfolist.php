<?php

namespace App\Filament\Resources\ProductReviews\Schemas;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\ProductReview;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ProductReviewInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')
                    ->label('Dikirim')
                    ->dateTime('d M Y H:i'),
                TextEntry::make('is_published')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Tayang' : 'Menunggu dicek')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
                TextEntry::make('product.name')
                    ->label('Produk'),
                TextEntry::make('rating')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($state): string => str_repeat('★', (int) $state).str_repeat('☆', 5 - (int) $state).' ('.(int) $state.' dari 5)'),
                TextEntry::make('author_name')
                    ->label('Nama yang tampil'),
                TextEntry::make('order.code')
                    ->label('Pesanan')
                    ->url(fn (ProductReview $record): string => OrderResource::getUrl('view', ['record' => $record->order_id])),
                TextEntry::make('body')
                    ->label('Ulasan')
                    ->placeholder('Tanpa komentar, hanya nilai')
                    ->columnSpanFull(),
                TextEntry::make('published_at')
                    ->label('Ditayangkan')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ]);
    }
}
