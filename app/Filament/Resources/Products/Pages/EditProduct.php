<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\DeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditProduct extends EditRecord
{
    protected static string $resource = ProductResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make()
                ->modalDescription('Produk disembunyikan dari toko dan bisa dipulihkan. Riwayat pesanan dan stok tetap utuh.')
                ->visible(fn (Product $record): bool => ProductResource::canDelete($record)),
            RestoreAction::make()
                ->visible(fn (Product $record): bool => ProductResource::canDelete($record) && $record->trashed()),
        ];
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        if (isset($data['sku'])) {
            $data['sku'] = strtoupper(str_replace(' ', '', (string) $data['sku']));
        }

        return $data;
    }
}
