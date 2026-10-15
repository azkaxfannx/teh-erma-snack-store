<?php

namespace App\Filament\Resources\ActivityLogs\Tables;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ActivityLogsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['user', 'subject']))
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),

                TextColumn::make('user.name')
                    ->label('Pengguna')
                    ->placeholder('Sistem')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('action')
                    ->label('Aksi')
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('subject')
                    ->label('Subjek')
                    ->state(function (ActivityLog $record): string {
                        if (! $record->subject_type) {
                            return '-';
                        }

                        $type = class_basename($record->subject_type);

                        if ($record->subject instanceof Order) {
                            return $record->subject->code;
                        }

                        return "{$type} #{$record->subject_id}";
                    })
                    ->url(function (ActivityLog $record): ?string {
                        if ($record->subject instanceof Order || $record->subject_type === Order::class || $record->subject_type === 'order' || $record->subject_type === 'orders') {
                            return "/admin/orders/{$record->subject_id}";
                        }

                        return null;
                    })
                    ->openUrlInNewTab()
                    ->color(fn (ActivityLog $record): ?string => ($record->subject instanceof Order || $record->subject_type === Order::class || $record->subject_type === 'order' || $record->subject_type === 'orders') ? 'primary' : null),

                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->searchable()
                    ->wrap(),

                TextColumn::make('ip')
                    ->label('IP')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('action')
                    ->label('Aksi')
                    ->options(fn (): array => ActivityLog::query()
                        ->whereNotNull('action')
                        ->distinct()
                        ->pluck('action', 'action')
                        ->all()
                    ),

                SelectFilter::make('user_id')
                    ->label('Pengguna')
                    ->options(fn (): array => User::query()->pluck('name', 'id')->all()),

                Filter::make('created_at')
                    ->label('Rentang tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
