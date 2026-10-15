<?php

namespace App\Filament\Resources\StockOpnames\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Services\StockOpnameService;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditStockOpname extends EditRecord
{
    protected static string $resource = StockOpnameResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        if ($this->record->isPosted()) {
            abort(403, 'Stock opname yang sudah diposting tidak bisa diedit.');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('posting')
                ->label('Posting')
                ->color('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->visible(function (): bool {
                    $user = auth()->user();

                    return $user && in_array($user->role, [UserRole::Owner, UserRole::Admin], true) && ! $this->record->isPosted();
                })
                ->requiresConfirmation()
                ->modalHeading('Posting Stock Opname')
                ->modalDescription('Jumlah yang kamu isi di form ini disimpan dulu, lalu stok tiap produk disamakan dengan jumlah hitungan. Langkah ini tidak bisa dibatalkan.')
                ->action(function (): void {
                    // simpan isian form dulu: posting membaca counted_qty dari database, bukan dari form yang belum disimpan
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

                    try {
                        app(StockOpnameService::class)->post($this->record, auth()->id());
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();

                        return;
                    }

                    if (Settings::get('stock.allow_negative', false)) {
                        Notification::make()
                            ->success()
                            ->persistent()
                            ->title('Stock opname berhasil diposting')
                            ->body("Stok sudah sesuai hitungan. Sekarang matikan pengaturan 'Boleh jual walau stok habis' di menu Pengaturan supaya toko berhenti menjual barang yang habis.")
                            ->send();
                    } else {
                        Notification::make()
                            ->success()
                            ->title('Stock opname berhasil diposting')
                            ->send();
                    }

                    $this->redirect(StockOpnameResource::getUrl('view', ['record' => $this->record]));
                }),
            DeleteAction::make()
                ->visible(fn (): bool => StockOpnameResource::canDelete($this->record)),
        ];
    }

    protected function afterSave(): void
    {
        foreach ($this->record->items as $item) {
            $diff = (int) $item->counted_qty - (int) $item->system_qty;
            if ($item->difference !== $diff) {
                $item->update(['difference' => $diff]);
            }
        }
    }
}
