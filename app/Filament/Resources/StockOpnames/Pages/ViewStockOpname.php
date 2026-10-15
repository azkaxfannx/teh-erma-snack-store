<?php

namespace App\Filament\Resources\StockOpnames\Pages;

use App\Enums\UserRole;
use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Services\StockOpnameService;
use App\Support\Settings;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewStockOpname extends ViewRecord
{
    protected static string $resource = StockOpnameResource::class;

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
                ->modalDescription(function (): string {
                    $items = $this->record->items;
                    $selisihItems = $items->filter(fn ($item) => ((int) $item->counted_qty) !== ((int) $item->system_qty));
                    $count = $selisihItems->count();
                    $totalDiff = $selisihItems->sum(fn ($item) => abs((int) $item->counted_qty - (int) $item->system_qty));

                    return "Terdapat {$count} produk dengan selisih (total selisih {$totalDiff} pcs). Yakin ingin posting stock opname ini?";
                })
                ->action(function (): void {
                    try {
                        app(StockOpnameService::class)->post($this->record, auth()->id());
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                        $this->record->refresh();

                        return;
                    }
                    // service memposting lewat instance baru (lockForUpdate); tanpa refresh tombol dan status di layar basi
                    $this->record->refresh();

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

                    $this->refreshFormData(['status', 'posted_at', 'user_id']);
                }),
            EditAction::make()
                ->visible(fn (): bool => StockOpnameResource::canEdit($this->record)),
        ];
    }
}
