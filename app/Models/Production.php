<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'product_id', 'recipe_id', 'warehouse_id', 'batches', 'planned_qty', 'actual_qty', 'produced_at',
    'expires_at', 'material_cost', 'labor_cost', 'overhead_cost', 'total_cost', 'unit_cost', 'status', 'posted_at',
    'user_id', 'notes',
])]
class Production extends Model
{
    protected function casts(): array
    {
        return [
            'batches' => 'decimal:2',
            'produced_at' => 'date',
            'expires_at' => 'date',
            'unit_cost' => 'decimal:2',
            'posted_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function recipe(): BelongsTo
    {
        return $this->belongsTo(Recipe::class);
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
        return $this->hasMany(ProductionItem::class);
    }

    public function lots(): HasMany
    {
        return $this->hasMany(StockLot::class);
    }

    public function isPosted(): bool
    {
        return $this->status === 'posted';
    }
}
