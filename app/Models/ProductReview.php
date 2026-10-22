<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ulasan pembeli. Ditulis pembeli dari halaman pesanannya (pesanan web yang sudah dikirim atau selesai), tayang sesudah
 * disetujui admin di panel. Isi ulasan tidak pernah disunting admin: pilihannya tayangkan, sembunyikan, atau hapus.
 */
#[Fillable(['product_id', 'order_id', 'author_name', 'rating', 'body', 'is_published', 'published_at'])]
class ProductReview extends Model
{
    protected function casts(): array
    {
        return ['rating' => 'integer', 'is_published' => 'boolean', 'published_at' => 'datetime'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * Rata-rata dan jumlah ulasan yang TAYANG per produk, satu query untuk banyak produk (halaman produk, llms.txt).
     * Produk tanpa ulasan tayang tidak punya baris, jadi pemanggil tidak pernah menulis "0 ulasan" atau nilai karangan.
     *
     * @param  list<int>  $productIds
     * @return array<int, array{rata: float, jumlah: int}>
     */
    public static function summaries(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        return self::query()->where('is_published', true)->whereIn('product_id', $productIds)
            ->groupBy('product_id')->selectRaw('product_id, COUNT(*) as jumlah, AVG(rating) as rata')->get()
            ->mapWithKeys(fn (self $r): array => [(int) $r->product_id => ['rata' => round((float) $r->getAttribute('rata'), 1), 'jumlah' => (int) $r->getAttribute('jumlah')]])
            ->all();
    }

    /** "4,8" untuk tampilan dan teks agen AI (desimal koma, satu angka di belakang koma). */
    public static function formatNilai(float $rata): string
    {
        return number_format($rata, 1, ',', '.');
    }
}
