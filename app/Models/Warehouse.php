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

    protected static function booted(): void
    {
        static::saving(function (Warehouse $warehouse): void {
            if ($warehouse->code !== null) {
                $warehouse->code = strtoupper(str_replace(' ', '', $warehouse->code));
            }

            if ($warehouse->is_default) {
                $warehouse->is_active = true;

                $query = static::query()->where('is_default', true);
                if ($warehouse->exists) {
                    $query->whereKeyNot($warehouse->getKey());
                }
                $query->update(['is_default' => false]);
            }
        });
    }

    /** Lokasi bawaan (stok yang dijual toko online). Dibuat seeder; satu-satunya kalau belum ada gudang lain. */
    public static function default(): self
    {
        return static::query()->where('is_default', true)->first()
            ?? static::query()->orderBy('id')->firstOrFail();
    }
}
