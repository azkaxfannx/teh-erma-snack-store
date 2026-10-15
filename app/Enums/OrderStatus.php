<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasIcon, HasLabel
{
    case Draft = 'draft';
    case PendingPayment = 'pending_payment';
    case Paid = 'paid';
    case Processing = 'processing';
    case Shipped = 'shipped';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Returned = 'returned';

    public function getLabel(): string
    {
        return match ($this) {
            self::Draft => 'Draft',
            self::PendingPayment => 'Menunggu bayar',
            self::Paid => 'Dibayar',
            self::Processing => 'Dikemas',
            self::Shipped => 'Dikirim',
            self::Completed => 'Selesai',
            self::Cancelled => 'Batal',
            self::Returned => 'Retur',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Draft => 'gray',
            self::PendingPayment => 'warning',
            self::Paid => 'success',
            self::Processing => 'info',
            self::Shipped => 'primary',
            self::Completed => 'success',
            self::Cancelled => 'danger',
            self::Returned => 'danger',
        };
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Draft => 'heroicon-o-pencil-square',
            self::PendingPayment => 'heroicon-o-clock',
            self::Paid => 'heroicon-o-banknotes',
            self::Processing => 'heroicon-o-archive-box',
            self::Shipped => 'heroicon-o-truck',
            self::Completed => 'heroicon-o-check-badge',
            self::Cancelled => 'heroicon-o-x-circle',
            self::Returned => 'heroicon-o-arrow-uturn-left',
        };
    }

    /** Status yang sudah dibayar dan dihitung sebagai omzet. */
    public function isPaidLike(): bool
    {
        return in_array($this, [self::Paid, self::Processing, self::Shipped, self::Completed], true);
    }

    /** @return list<self> status tujuan yang sah dari status ini (alur kerja panel) */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::PendingPayment, self::Paid, self::Cancelled],
            self::PendingPayment => [self::Paid, self::Cancelled],
            self::Paid => [self::Processing, self::Shipped, self::Completed, self::Cancelled],
            self::Processing => [self::Shipped, self::Completed, self::Cancelled],
            self::Shipped => [self::Completed, self::Returned],
            self::Completed => [self::Returned],
            self::Cancelled, self::Returned => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }
}
