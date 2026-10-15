<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['slug', 'title', 'excerpt', 'body', 'meta_description', 'footer_group', 'sort_order', 'is_published'])]
class Page extends Model
{
    /** Halaman yang punya alamat pendek di root (contoh /kebijakan-privasi). Halaman tambahan memakai /halaman/{slug}. */
    public const FIXED_SLUGS = [
        'tentang-kami',
        'cara-pesan',
        'pengiriman',
        'syarat-dan-ketentuan',
        'kebijakan-privasi',
        'kebijakan-pengembalian',
    ];

    public function url(): string
    {
        return in_array($this->slug, self::FIXED_SLUGS, true)
            ? route('page.fixed', $this->slug)
            : route('page', $this->slug);
    }

    protected function casts(): array
    {
        return ['is_published' => 'boolean'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderBy('title');
    }
}
