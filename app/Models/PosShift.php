<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id', 'warehouse_id', 'opened_at', 'opening_cash', 'closed_at', 'expected_cash', 'counted_cash',
    'difference', 'notes',
])]
class PosShift extends Model
{
    protected function casts(): array
    {
        return ['opened_at' => 'datetime', 'closed_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function isOpen(): bool
    {
        return $this->closed_at === null;
    }

    /** Uang tunai yang seharusnya ada di laci: kas awal + penjualan tunai yang lunas di shift ini. */
    public function cashSales(): int
    {
        return (int) Payment::query()
            ->whereIn('order_id', $this->orders()->select('id'))
            ->where('method', PaymentMethod::Cash->value)
            ->where('status', PaymentStatus::Paid->value)
            ->sum('amount');
    }

    public function qrisSales(): int
    {
        return (int) Payment::query()
            ->whereIn('order_id', $this->orders()->select('id'))
            ->where('method', PaymentMethod::MidtransQris->value)
            ->where('status', PaymentStatus::Paid->value)
            ->sum('amount');
    }

    public function expectedCash(): int
    {
        return (int) $this->opening_cash + $this->cashSales();
    }
}
