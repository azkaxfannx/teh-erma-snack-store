<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

#[Fillable([
    'code', 'supplier_id', 'supplier_name', 'purchased_at', 'subtotal', 'other_cost', 'total', 'payment_status',
    'paid_amount', 'receipt_photo', 'status', 'posted_at', 'user_id', 'notes',
])]
class Purchase extends Model
{
    protected function casts(): array
    {
        return [
            'purchased_at' => 'date',
            'posted_at' => 'datetime',
            'subtotal' => 'integer',
            'other_cost' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
        ];
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseItem::class);
    }

    public function cashTransactions(): MorphMany
    {
        return $this->morphMany(CashTransaction::class, 'reference');
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }

    public function supplierLabel(): string
    {
        return $this->supplier?->name ?? $this->supplier_name ?? '-';
    }
}
