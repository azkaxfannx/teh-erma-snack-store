<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'is_system'])]
class CashCategory extends Model
{
    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(CashTransaction::class);
    }

    public function isUsed(): bool
    {
        return $this->transactions()->exists();
    }
}
