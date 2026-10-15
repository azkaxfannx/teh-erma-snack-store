<?php

namespace App\Filament\Resources\Productions\Pages;

use App\Filament\Resources\Productions\ProductionResource;
use App\Services\ProductionService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditProduction extends EditRecord
{
    protected static string $resource = ProductionResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        if ($this->record->isPosted()) {
            abort(403, 'Produksi yang sudah diposting tidak bisa diedit.');
        }
    }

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
                    // Simpan form dulu sebelum posting
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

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

                        return;
                    }

                    $hppFormatted = 'Rp' . number_format((float) $posted->unit_cost, 2, ',', '.');
                    Notification::make()
                        ->success()
                        ->title('Produksi berhasil diposting')
                        ->body("HPP per pcs: {$hppFormatted}")
                        ->send();

                    $this->redirect(ProductionResource::getUrl('view', ['record' => $this->record]));
                }),
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (): bool => ProductionResource::canDelete($this->record)),
        ];
    }
}
