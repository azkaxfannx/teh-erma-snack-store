<?php

namespace App\Filament\Resources\ResellerApplications\Tables;

use App\Enums\ResellerApplicationStatus;
use App\Models\ResellerApplication;
use App\Services\ResellerService;
use App\Support\Phone;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ResellerApplicationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state))
                    ->url(fn (ResellerApplication $record): ?string => $record->phone
                        ? Phone::waLink($record->phone, "Halo {$record->name}, terima kasih sudah daftar reseller Teh Erma Snack. Kami ingin mengonfirmasi pendaftaran Anda.")
                        : null)
                    ->openUrlInNewTab(),
                TextColumn::make('city')
                    ->label('Kota')
                    ->searchable(),
                TextColumn::make('business_type')
                    ->label('Jenis usaha')
                    ->placeholder('-'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(ResellerApplicationStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                static::getMarkContactedAction(),
                static::getApproveAction(),
                static::getRejectAction(),
                static::getNotesAction(),
            ]);
    }

    public static function getMarkContactedAction(): Action
    {
        return Action::make('markContacted')
            ->label('Sudah dihubungi')
            ->icon(Heroicon::OutlinedPhone)
            ->color('info')
            ->visible(fn (ResellerApplication $record): bool => $record->status === ResellerApplicationStatus::New)
            ->action(function (ResellerApplication $record): void {
                $record->forceFill([
                    'status' => ResellerApplicationStatus::Contacted,
                    'handled_by' => auth()->id(),
                ])->save();

                Notification::make()
                    ->success()
                    ->title('Status diubah: Sudah dihubungi')
                    ->send();
            });
    }

    public static function getApproveAction(): Action
    {
        return Action::make('approve')
            ->label('Setujui jadi reseller')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->requiresConfirmation()
            ->visible(fn (ResellerApplication $record): bool => in_array($record->status, [ResellerApplicationStatus::New, ResellerApplicationStatus::Contacted], true))
            ->action(function (ResellerApplication $record): void {
                $customer = app(ResellerService::class)->approve($record, auth()->user());

                Notification::make()
                    ->success()
                    ->title("Pelanggan {$customer->name} sekarang reseller.")
                    ->send();
            });
    }

    public static function getRejectAction(): Action
    {
        return Action::make('reject')
            ->label('Tolak')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('danger')
            ->visible(fn (ResellerApplication $record): bool => in_array($record->status, [ResellerApplicationStatus::New, ResellerApplicationStatus::Contacted], true))
            ->schema([
                Textarea::make('admin_notes')
                    ->label('Alasan penolakan')
                    ->required(),
            ])
            ->action(function (array $data, ResellerApplication $record): void {
                $record->forceFill([
                    'status' => ResellerApplicationStatus::Rejected,
                    'admin_notes' => $data['admin_notes'],
                    'handled_by' => auth()->id(),
                ])->save();

                Notification::make()
                    ->warning()
                    ->title('Pendaftaran reseller ditolak')
                    ->send();
            });
    }

    public static function getNotesAction(): Action
    {
        return Action::make('notes')
            ->label('Catatan')
            ->icon(Heroicon::OutlinedPencilSquare)
            ->fillForm(fn (ResellerApplication $record): array => [
                'admin_notes' => $record->admin_notes,
            ])
            ->schema([
                Textarea::make('admin_notes')
                    ->label('Catatan admin')
                    ->nullable(),
            ])
            ->action(function (array $data, ResellerApplication $record): void {
                $record->forceFill([
                    'admin_notes' => $data['admin_notes'] ?? null,
                ])->save();

                Notification::make()
                    ->success()
                    ->title('Catatan berhasil disimpan')
                    ->send();
            });
    }
}
