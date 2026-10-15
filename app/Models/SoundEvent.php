<?php

namespace App\Models;

use App\Enums\SoundKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['payment_id', 'kind', 'amount', 'text'])]
class SoundEvent extends Model
{
    protected function casts(): array
    {
        return ['kind' => SoundKind::class, 'amount' => 'integer'];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }
}
