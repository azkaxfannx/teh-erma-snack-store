<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'warehouse_id', 'production_id', 'lot_code', 'produced_at', 'expires_at', 'qty_initial', 'qty_remaining'])]
class StockLot extends Model
{
    protected function casts(): array
    {
        return [
            'produced_at' => 'date',
            'expires_at' => 'date',
            'qty_initial' => 'integer',
            'qty_remaining' => 'integer',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function production(): BelongsTo
    {
        return $this->belongsTo(Production::class);
    }
}
