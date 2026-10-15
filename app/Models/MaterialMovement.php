<?php

namespace App\Models;

use App\Enums\MaterialMovementType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'material_id', 'type', 'qty_change', 'unit_cost', 'stock_after', 'avg_cost_after', 'reference_type',
    'reference_id', 'user_id', 'note',
])]
class MaterialMovement extends Model
{
    protected function casts(): array
    {
        return [
            'type' => MaterialMovementType::class,
            'qty_change' => 'decimal:3',
            'unit_cost' => 'decimal:4',
            'stock_after' => 'decimal:3',
            'avg_cost_after' => 'decimal:4',
        ];
    }

    public function material(): BelongsTo
    {
        return $this->belongsTo(Material::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
