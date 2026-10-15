<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\Productions\ProductionResource;
use App\Services\ProductionService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewProduction extends ViewRecord
{
    protected static string $resource = ProductionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('posting')
                ->label('Posting')
                ->color('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->visible(fn (): bool => ! $this->record->isPosted())
                ->requiresConfirmation()
                ->modalHeading('Posting Hasil Produksi')
                ->modalDescription('Stok bahan akan berkurang sesuai pemakaian, dan stok produk bertambah sebesar hasil jadi. Biaya HPP per pcs akan dihitung otomatis.')
                ->schema([
                    TextInput::make('actual_qty')
                        ->label('Hasil jadi sebenarnya (pcs)')
                        ->numeric()
                        ->integer()
                        ->minValue(1)
                        ->default($this->record->planned_qty)
                        ->required(),
                ])
                ->action(function (array $data): void {
                    try {
                        $posted = app(ProductionService::class)->post(
                            $this->record,
                            (int) $data['actual_qty'],
                            auth()->id(),
                        );
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()
                            ->danger()
                            ->title($e->getMessage())
                            ->send();

                        $this->record->refresh();

                        return;
                    }

                    $this->record->refresh();

                    $hppFormatted = 'Rp' . number_format((float) $posted->unit_cost, 2, ',', '.');
                    Notification::make()
                        ->success()
                        ->title('Produksi berhasil diposting')
                        ->body("HPP per pcs: {$hppFormatted}")
                        ->send();

                    $this->refreshFormData([
                        'actual_qty',
                        'material_cost',
                        'total_cost',
                        'unit_cost',
                        'status',
                        'posted_at',
                        'user_id',
                    ]);
                }),
            EditAction::make()
                ->visible(fn (): bool => ProductionResource::canEdit($this->record)),
        ];
    }
}
