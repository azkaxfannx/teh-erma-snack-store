<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\Productions\ProductionResource;
use App\Models\Recipe;
use App\Services\ProductionService;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;

class CreateProduction extends CreateRecord
{
    protected static string $resource = ProductionResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        $recipe = Recipe::query()->findOrFail((int) $data['recipe_id']);

        return app(ProductionService::class)->createDraft(
            recipe: $recipe,
            batches: (float) $data['batches'],
            warehouseId: (int) $data['warehouse_id'],
            producedAt: $data['produced_at'],
            userId: auth()->id(),
        );
    }

    protected function getRedirectUrl(): string
    {
        return ProductionResource::getUrl('edit', ['record' => $this->record]);
    }
}
