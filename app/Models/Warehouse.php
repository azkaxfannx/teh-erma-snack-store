<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'address', 'is_default', 'is_active'])]
class Warehouse extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return ['is_default' => 'boolean', 'is_active' => 'boolean'];
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    /** Lokasi bawaan (stok yang dijual toko online). Dibuat seeder; satu-satunya kalau belum ada gudang lain. */
    public static function default(): self
    {
        return static::query()->where('is_default', true)->first()
            ?? static::query()->orderBy('id')->firstOrFail();
    }
}
