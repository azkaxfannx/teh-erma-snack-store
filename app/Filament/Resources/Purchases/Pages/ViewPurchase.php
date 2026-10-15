<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\CashAccount;
use App\Services\PurchaseService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewPurchase extends ViewRecord
{
    protected static string $resource = PurchaseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('posting')
                ->label('Posting')
                ->color('success')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->visible(fn (): bool => ! $this->record->isPosted())
                ->requiresConfirmation()
                ->modalHeading('Posting Belanja')
                ->modalDescription('Stok bahan baku atau produk jadi akan bertambah, dan pembayaran akan dicatat di buku kas.')
                ->schema([
                    Select::make('cash_account_id')
                        ->label('Dibayar dari akun kas')
                        ->options(fn () => CashAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->required(fn (): bool => $this->record->payment_status !== 'unpaid')
                        ->visible(fn (): bool => $this->record->payment_status !== 'unpaid'),
                ])
                ->action(function (array $data): void {
                    try {
                        $cashAccountId = ! empty($data['cash_account_id']) ? (int) $data['cash_account_id'] : null;
                        app(PurchaseService::class)->post(
                            $this->record,
                            $cashAccountId,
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

                    Notification::make()
                        ->success()
                        ->title('Belanja berhasil diposting')
                        ->send();

                    $this->refreshFormData([
                        'status',
                        'posted_at',
                        'subtotal',
                        'total',
                        'paid_amount',
                        'user_id',
                    ]);
                }),
            EditAction::make()
                ->visible(fn (): bool => PurchaseResource::canEdit($this->record)),
        ];
    }
}
