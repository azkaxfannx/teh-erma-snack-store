<?php

namespace App\Filament\Resources\Purchases\Pages;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\CashAccount;
use App\Services\PurchaseService;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditPurchase extends EditRecord
{
    protected static string $resource = PurchaseResource::class;

    public function mount(int | string $record): void
    {
        parent::mount($record);

        if ($this->record->isPosted()) {
            abort(403, 'Belanja yang sudah diposting tidak bisa diedit.');
        }
    }

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $subtotal = 0;
        if (! empty($data['items'])) {
            foreach ($data['items'] as $item) {
                $qty = (float) ($item['qty'] ?? 0);
                $price = (float) ($item['unit_price'] ?? 0);
                $subtotal += (int) round($qty * $price);
            }
        }

        $otherCost = (int) ($data['other_cost'] ?? 0);
        $total = $subtotal + $otherCost;

        $data['subtotal'] = $subtotal;
        $data['total'] = $total;

        $paymentStatus = $data['payment_status'] ?? 'paid';
        if ($paymentStatus === 'paid') {
            $data['paid_amount'] = $total;
        } elseif ($paymentStatus === 'unpaid') {
            $data['paid_amount'] = 0;
        }

        return $data;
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
                    // Simpan form dulu sebelum memanggil service
                    $this->save(shouldRedirect: false, shouldSendSavedNotification: false);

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

                        return;
                    }

                    Notification::make()
                        ->success()
                        ->title('Belanja berhasil diposting')
                        ->send();

                    $this->redirect(PurchaseResource::getUrl('view', ['record' => $this->record]));
                }),
            ViewAction::make(),
            DeleteAction::make()
                ->visible(fn (): bool => PurchaseResource::canDelete($this->record)),
        ];
    }

    protected function afterSave(): void
    {
        $subtotal = 0;
        foreach ($this->record->items as $item) {
            $lineTotal = (int) round((float) $item->qty * (float) $item->unit_price);
            if ($item->line_total !== $lineTotal) {
                $item->update(['line_total' => $lineTotal]);
            }
            $subtotal += $lineTotal;
        }

        $total = $subtotal + (int) $this->record->other_cost;
        $paidAmount = (int) $this->record->paid_amount;
        if ($this->record->payment_status === 'paid') {
            $paidAmount = $total;
        } elseif ($this->record->payment_status === 'unpaid') {
            $paidAmount = 0;
        }

        $this->record->update([
            'subtotal' => $subtotal,
            'total' => $total,
            'paid_amount' => $paidAmount,
        ]);
    }
}
