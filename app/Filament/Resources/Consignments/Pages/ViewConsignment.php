<?php

namespace App\Filament\Resources\Consignments\Pages;

use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Consignments\ConsignmentResource;
use App\Models\CashAccount;
use App\Models\Consignment;
use App\Services\ConsignmentService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Support\Icons\Heroicon;

class ViewConsignment extends ViewRecord
{
    protected static string $resource = ConsignmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('settle')
                ->label('Setor hasil')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (Consignment $record): bool => ConsignmentResource::canCreate() && $record->status === 'open')
                ->schema(function (Consignment $record): array {
                    $fields = [];
                    foreach ($record->items as $item) {
                        $prodName = $item->product?->name ?? 'Produk';
                        $remaining = $item->remaining();
                        $fields[] = Section::make($prodName)
                            ->description("Dikirim: {$item->qty_consigned} pcs | Sisa: {$remaining} pcs | Harga titip: ".Money::rupiah($item->price))
                            ->schema([
                                Grid::make(2)->schema([
                                    TextInput::make("items.{$item->id}.sold")
                                        ->label('Terjual (pcs)')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->default(0)
                                        ->required(),
                                    TextInput::make("items.{$item->id}.returned")
                                        ->label('Kembali (pcs)')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->default($remaining)
                                        ->required(),
                                ]),
                            ]);
                    }

                    $fields[] = Select::make('cash_account_id')
                        ->label('Setor ke akun kas')
                        ->options(fn () => CashAccount::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                        ->searchable()
                        ->helperText('Wajib dipilih jika ada barang yang terjual.');

                    return $fields;
                })
                ->action(function (array $data, Consignment $record): void {
                    try {
                        $hasil = [];
                        foreach ($record->items as $item) {
                            $sold = (int) ($data['items'][$item->id]['sold'] ?? 0);
                            $returned = (int) ($data['items'][$item->id]['returned'] ?? 0);
                            $hasil[$item->id] = [
                                'sold' => $sold,
                                'returned' => $returned,
                            ];
                        }

                        $cashAccountId = ! empty($data['cash_account_id']) ? (int) $data['cash_account_id'] : null;

                        app(ConsignmentService::class)->settle($record, $hasil, $cashAccountId, auth()->id());

                        Notification::make()->success()->title('Setoran titip jual berhasil dicatat.')->send();
                    } catch (InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }

                    $record->refresh();
                }),

            Action::make('cancel')
                ->label('Batalkan')
                ->icon(Heroicon::OutlinedXCircle)
                ->color('danger')
                ->visible(fn (Consignment $record): bool => ConsignmentResource::canCreate() && $record->status === 'open' && $record->items->sum('qty_sold') === 0)
                ->requiresConfirmation()
                ->modalHeading('Batalkan Titip Jual')
                ->modalDescription('Semua barang yang dititipkan akan dikembalikan ke stok lokasi. Yakin ingin membatalkan titip jual ini?')
                ->action(function (Consignment $record): void {
                    try {
                        app(ConsignmentService::class)->cancel($record, auth()->id());
                        Notification::make()->success()->title('Titip jual berhasil dibatalkan dan stok dikembalikan.')->send();
                    } catch (InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }

                    $record->refresh();
                }),
        ];
    }
}
