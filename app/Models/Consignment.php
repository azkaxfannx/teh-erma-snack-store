<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'customer_id', 'warehouse_id', 'consigned_at', 'due_at', 'status', 'user_id', 'notes'])]
class Consignment extends Model
{
    protected function casts(): array
    {
        return ['consigned_at' => 'date', 'due_at' => 'date'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(ConsignmentItem::class);
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    public function totalQty(): int
    {
        return (int) $this->items->sum('qty_consigned');
    }

    public function totalValue(): int
    {
        return (int) $this->items->sum(fn (ConsignmentItem $item) => $item->qty_consigned * $item->price);
    }
}
