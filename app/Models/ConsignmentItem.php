<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['consignment_id', 'product_id', 'qty_consigned', 'qty_sold', 'qty_returned', 'price', 'expires_at'])]
class ConsignmentItem extends Model
{
    protected function casts(): array
    {
        return [
            'qty_consigned' => 'integer',
            'qty_sold' => 'integer',
            'qty_returned' => 'integer',
            'price' => 'integer',
            'expires_at' => 'date',
        ];
    }

    public function consignment(): BelongsTo
    {
        return $this->belongsTo(Consignment::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    /** Sisa di toko titip: dititip dikurangi laku dan ditarik. */
    public function remaining(): int
    {
        return max(0, $this->qty_consigned - $this->qty_sold - $this->qty_returned);
    }
}
