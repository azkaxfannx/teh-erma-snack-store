<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'purchase_id', 'material_id', 'product_id', 'description', 'qty', 'unit_name', 'unit_factor', 'unit_price',
    'line_total', 'expires_at', 'origin_permit_number', 'origin_ingredients',
])]
class PurchaseItem extends Model
{
    protected function casts(): array
    {
        return [
            'qty' => 'decimal:3',
            'unit_factor' => 'decimal:3',
            'unit_price' => 'integer',
            'line_total' => 'integer',
            'expires_at' => 'date',
        ];
    }

    public function purchase(): BelongsTo
    {
        return $this->belongsTo(Purchase::class);
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Jumlah dalam satuan pakai bahan (qty satuan beli x isi per satuan beli). */
    public function baseQty(): float
    {
        return (float) $this->qty * (float) $this->unit_factor;
    }
}
