<?php

namespace App\Models;

use App\Enums\CustomerType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'customer_type', 'min_qty', 'price', 'discount_percent', 'is_active'])]
class PriceTier extends Model
{
    protected function casts(): array
    {
        return [
            'customer_type' => CustomerType::class,
            'min_qty' => 'integer',
            'price' => 'integer',
            'discount_percent' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Harga per pcs untuk produk tertentu menurut tier ini. */
    public function priceFor(Product $product): int
    {
        if ($this->price !== null) {
            return (int) $this->price;
        }

        $percent = (float) ($this->discount_percent ?? 0);

        return (int) round($product->price * (100 - $percent) / 100);
    }
}
