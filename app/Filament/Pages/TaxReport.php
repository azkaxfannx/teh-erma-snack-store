<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Models\TaxPayment;
use App\Services\TaxService;
use App\Support\Money;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TaxReport extends Page implements HasTable
{
    use HasRoleAccess;
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedReceiptPercent;

    protected static string|\UnitEnum|null $navigationGroup = 'Keuangan';

    protected static ?int $navigationSort = 5;

    protected static ?string $navigationLabel = 'Pajak UMKM';

    protected static ?string $title = 'Pajak UMKM';

    protected string $view = 'filament.pages.tax-report';

    /** @return list<UserRole> */
    protected static function viewRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    /** @return list<UserRole> */
    protected static function manageRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    public static function canManage(): bool
    {
        return static::currentUserHas(static::manageRoles());
    }

    public function table(Table $table): Table
    {
        $currentYear = (int) now()->year;
        $yearOptions = [];
        for ($y = $currentYear; $y >= $currentYear - 3; $y--) {
            $yearOptions[(string) $y] = (string) $y;
        }

        return $table
            ->records(function (?array $filters): array {
                $year = (int) ($filters['year']['value'] ?? now()->year);
                $maxMonth = ($year === (int) now()->year) ? (int) now()->month : 12;

                $payments = TaxPayment::query()
                    ->where('year', $year)
                    ->get()
                    ->keyBy('month');

                $rows = [];
                for ($m = 1; $m <= $maxMonth; $m++) {
                    $payment = $payments->get($m);
                    if (! $payment) {
                        $payment = new TaxPayment([
                            'year' => $year,
                            'month' => $m,
                            'gross_revenue' => 0,
                            'taxable_base' => 0,
                            'tax_amount' => 0,
                            'paid_at' => null,
                        ]);
                        $payment->id = $year * 100 + $m;
                    }
                    $rows[$payment->getKey()] = $payment;
                }

                return $rows;
            })
            ->columns([
                TextColumn::make('month')
                    ->label('Bulan')
                    ->formatStateUsing(fn ($state): string => match ((int) $state) {
                        1 => 'Januari',
                        2 => 'Februari',
                        3 => 'Maret',
                        4 => 'April',
                        5 => 'Mei',
                        6 => 'Juni',
                        7 => 'Juli',
                        8 => 'Agustus',
                        9 => 'September',
                        10 => 'Oktober',
                        11 => 'November',
                        12 => 'Desember',
                        default => (string) $state,
                    }),
                TextColumn::make('gross_revenue')
                    ->label('Omzet')
                    ->state(function (TaxPayment $record): int {
                        $summary = app(TaxService::class)->summary($record->year, $record->month);

                        return $summary['gross_revenue'];
                    })
                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('taxable_base')
                    ->label('Dasar pajak')
                    ->state(function (TaxPayment $record): int {
                        $summary = app(TaxService::class)->summary($record->year, $record->month);

                        return $summary['taxable_base'];
                    })
                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('tax_amount')
                    ->label('Pajak')
                    ->state(function (TaxPayment $record): int {
                        $summary = app(TaxService::class)->summary($record->year, $record->month);

                        return $summary['tax_amount'];
                    })
                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(function (TaxPayment $record): string {
                        return $record->paid_at !== null ? 'Dibayar' : 'Belum';
                    })
                    ->color(fn (string $state): string => $state === 'Dibayar' ? 'success' : 'gray'),
            ])
            ->filters([
                SelectFilter::make('year')
                    ->label('Tahun')
                    ->options($yearOptions)
                    ->default((string) $currentYear),
            ])
            ->recordActions([
                Action::make('recordPayment')
                    ->label('Catat pembayaran')
                    ->icon(Heroicon::OutlinedReceiptPercent)
                    ->visible(fn (): bool => static::canManage())
                    ->schema([
                        DatePicker::make('paid_at')
                            ->label('Tanggal bayar')
                            ->default(now()->toDateString())
                            ->required(),
                        TextInput::make('receipt_number')
                            ->label('Nomor bukti (NTPN)')
                            ->maxLength(60),
                        FileUpload::make('receipt_file')
                            ->label('Bukti setor')
                            ->disk('public')
                            ->directory('pajak')
                            ->acceptedFileTypes(['image/*', 'application/pdf'])
                            ->maxSize(4096),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2),
                    ])
                    ->action(function (array $data, TaxPayment $record): void {
                        $summary = app(TaxService::class)->summary($record->year, $record->month);

                        TaxPayment::query()->updateOrCreate(
                            ['year' => $record->year, 'month' => $record->month],
                            [
                                'gross_revenue' => $summary['gross_revenue'],
                                'taxable_base' => $summary['taxable_base'],
                                'tax_amount' => $summary['tax_amount'],
                                'paid_at' => $data['paid_at'],
                                'receipt_number' => $data['receipt_number'] ?? null,
                                'receipt_file' => $data['receipt_file'] ?? null,
                                'notes' => $data['notes'] ?? null,
                            ]
                        );

                        Notification::make()
                            ->success()
                            ->title('Pembayaran pajak berhasil dicatat.')
                            ->send();
                    }),
            ])
            ->toolbarActions([]);
    }
}
