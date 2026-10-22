<?php

namespace App\Models;

use App\Enums\PermitType;
use App\Support\ImageVariants;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'category_id', 'sku', 'name', 'slug', 'tagline', 'description', 'ingredients', 'allergens', 'may_contain',
    'storage_instructions', 'net_weight_gram', 'weight_gram', 'length_cm', 'width_cm', 'height_cm', 'price',
    'compare_at_price', 'shelf_life_days', 'image', 'gallery', 'is_active', 'is_featured', 'sort_order',
    'min_stock', 'seo_title', 'seo_description',
])]
class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'allergens' => 'array',
            'gallery' => 'array',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'price' => 'integer',
            'compare_at_price' => 'integer',
            'price_valid_from' => 'datetime',
            'weight_gram' => 'integer',
            'net_weight_gram' => 'integer',
            'length_cm' => 'decimal:1',
            'width_cm' => 'decimal:1',
            'height_cm' => 'decimal:1',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function permits(): HasMany
    {
        return $this->hasMany(ProductPermit::class);
    }

    public function stockLevels(): HasMany
    {
        return $this->hasMany(StockLevel::class);
    }

    public function stockLots(): HasMany
    {
        return $this->hasMany(StockLot::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function recipes(): HasMany
    {
        return $this->hasMany(Recipe::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    public function priceTiers(): HasMany
    {
        return $this->hasMany(PriceTier::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * Ringkasan ulasan yang sudah tayang: rata-rata (satu desimal) dan jumlah, atau null kalau belum ada. Dipakai baris
     * bintang di halaman produk dan aggregateRating data terstruktur (hanya ditulis kalau ada ulasan asli).
     *
     * @return array{rata: float, jumlah: int}|null
     */
    public function reviewSummary(): ?array
    {
        return ProductReview::summaries([$this->id])[$this->id] ?? null;
    }

    /** Produk yang tampil di toko online. */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order')->orderBy('name');
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    /** URL foto utama; null kalau belum ada foto. */
    protected function imageUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->image ? Storage::disk('public')->url($this->image) : null);
    }

    /** @return list<string> URL semua foto (utama dulu, lalu galeri) */
    public function imageUrls(): array
    {
        $paths = array_values(array_filter([$this->image, ...($this->gallery ?? [])]));

        return array_map(fn (string $p): string => Storage::disk('public')->url($p), array_unique($paths));
    }

    /** URL foto ukuran kartu (varian 600 px kalau sudah dibuat, kalau belum foto aslinya). */
    public function thumbUrl(?string $path = null): ?string
    {
        return ImageVariants::url($path ?? $this->image);
    }

    /** srcset varian 600 px plus foto asli, atau null kalau varian belum ada. */
    public function imageSrcset(?string $path = null): ?string
    {
        return ImageVariants::srcset($path ?? $this->image);
    }

    /** srcset foto utama halaman produk: varian 600 dan 800 px plus foto asli (lihat ImageVariants::WIDTHS). */
    public function mainImageSrcset(): ?string
    {
        return ImageVariants::srcsetFor($this->image, ImageVariants::WIDTHS);
    }

    protected static function booted(): void
    {
        // tanggal mulai harga berlaku (Offer.validFrom di data terstruktur): saat produk dibuat dan tiap harga berubah
        static::saving(function (Product $product): void {
            if (! $product->exists || $product->isDirty('price') || $product->price_valid_from === null) {
                $product->price_valid_from = now();
            }
        });

        // varian kartu dibuat saat foto baru disimpan dari panel; kegagalan tidak boleh membatalkan simpan produk
        static::saved(function (Product $product): void {
            if (! $product->wasRecentlyCreated && ! $product->wasChanged(['image', 'gallery'])) {
                return;
            }
            foreach (array_filter([$product->image, ...($product->gallery ?? [])]) as $path) {
                foreach (ImageVariants::WIDTHS as $width) {
                    ImageVariants::ensure($path, $width);
                }
            }
        });
    }

    /** Stok yang bisa dijual di lokasi tertentu (on_hand dikurangi reservasi). */
    public function availableIn(int $warehouseId): int
    {
        $level = $this->relationLoaded('stockLevels')
            ? $this->stockLevels->firstWhere('warehouse_id', $warehouseId)
            : $this->stockLevels()->where('warehouse_id', $warehouseId)->first();

        return $level ? max(0, $level->on_hand - $level->reserved) : 0;
    }

    /** Nomor izin yang masih berlaku untuk jenis tertentu, atau null. Logo halal hanya tampil kalau ini ada. */
    public function activePermit(PermitType $type): ?ProductPermit
    {
        $permits = $this->relationLoaded('permits') ? $this->permits : $this->permits()->get();

        return $permits
            ->filter(fn (ProductPermit $p) => $p->type === $type && $p->isValid())
            ->sortByDesc('issued_at')
            ->first();
    }

    /** Berat kirim (gram) dengan memperhitungkan berat volumetrik kemasan (pembagi 6000, kurir menagih yang terberat). */
    public function chargeableWeightGram(): int
    {
        $actual = (int) $this->weight_gram;
        if ($this->length_cm && $this->width_cm && $this->height_cm) {
            $volumetric = (int) ceil(((float) $this->length_cm * (float) $this->width_cm * (float) $this->height_cm) / 6000 * 1000);

            return max($actual, $volumetric);
        }

        return $actual;
    }

    /** HPP per pcs terakhir dari produksi yang sudah diposting, kalau ada. */
    public function latestUnitCost(): ?float
    {
        $production = $this->productions()->where('status', 'posted')->latest('produced_at')->latest('id')->first();

        return $production ? (float) $production->unit_cost : null;
    }
}
