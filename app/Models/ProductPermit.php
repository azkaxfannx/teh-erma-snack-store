<?php

namespace App\Models;

use App\Enums\PermitType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'type', 'number', 'issued_at', 'expires_at', 'file', 'notes'])]
class ProductPermit extends Model
{
    protected function casts(): array
    {
        return [
            'type' => PermitType::class,
            'issued_at' => 'date',
            'expires_at' => 'date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Halal berlaku selama komposisi tidak berubah (expires_at kosong); P-IRT berlaku 5 tahun. */
    public function isValid(): bool
    {
        return $this->expires_at === null || $this->expires_at->endOfDay()->isFuture();
    }
}
