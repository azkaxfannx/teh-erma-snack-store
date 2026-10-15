<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'cash_account_id', 'cash_category_id', 'type', 'amount', 'occurred_at', 'description', 'reference_type',
    'reference_id', 'counter_account_id', 'is_owner_draw', 'proof', 'user_id',
])]
class CashTransaction extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'integer', 'occurred_at' => 'date', 'is_owner_draw' => 'boolean'];
    }

    public function account(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'cash_account_id');
    }

    public function counterAccount(): BelongsTo
    {
        return $this->belongsTo(CashAccount::class, 'counter_account_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(CashCategory::class, 'cash_category_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }

    public function isAutomatic(): bool
    {
        return $this->reference_type !== null && $this->reference_id !== null;
    }

    public function sourceLabel(): ?string
    {
        if (! $this->isAutomatic()) {
            return null;
        }

        $ref = $this->reference;
        if (! $ref) {
            $base = class_basename($this->reference_type);

            return "{$base} #{$this->reference_id}";
        }

        if ($ref instanceof Payment) {
            $code = $ref->order?->code ?? ('#'.$ref->order_id);

            return "Pembayaran {$code}";
        }

        if ($ref instanceof Consignment) {
            return "Titip jual {$ref->code}";
        }

        if (isset($ref->code)) {
            $base = class_basename($ref);
            $prefix = match ($base) {
                'Purchase' => 'Belanja',
                'Order' => 'Pesanan',
                default => $base,
            };

            return "{$prefix} {$ref->code}";
        }

        return class_basename($ref)." #{$ref->id}";
    }
}
