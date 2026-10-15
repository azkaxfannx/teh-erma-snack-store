<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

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

    /** Tabel yang mencatat lokasi. Tiga yang pertama ikut terhapus (cascade), sisanya membuat delete ditolak database. */
    private const USED_BY = ['stock_movements', 'stock_lots', 'stock_opnames', 'pos_shifts', 'orders', 'productions', 'consignments'];

    /** Sudah punya riwayat transaksi: jangan dihapus (riwayat stok ikut hilang), cukup dinonaktifkan. */
    public function isUsed(): bool
    {
        foreach (self::USED_BY as $table) {
            if (DB::table($table)->where('warehouse_id', $this->getKey())->exists()) {
                return true;
            }
        }

        return false;
    }

    protected static function booted(): void
    {
        static::saving(function (Warehouse $warehouse): void {
            if ($warehouse->code !== null) {
                $warehouse->code = strtoupper(str_replace(' ', '', $warehouse->code));
            }

            // bawaan satu-satunya tidak bisa dilepas begitu saja; pindahkan dengan menjadikan lokasi lain bawaan
            if (! $warehouse->is_default && $warehouse->exists && $warehouse->getOriginal('is_default')
                && static::query()->whereKeyNot($warehouse->getKey())->where('is_default', true)->doesntExist()) {
                $warehouse->is_default = true;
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
