<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Hanya testimoni ASLI dari pembeli. Section testimoni di beranda tersembunyi selama belum ada yang dipublikasikan. */
#[Fillable(['name', 'city', 'body', 'rating', 'source', 'photo', 'sort_order', 'is_published'])]
class Testimonial extends Model
{
    protected function casts(): array
    {
        return ['is_published' => 'boolean', 'rating' => 'integer'];
    }

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('is_published', true)->orderBy('sort_order')->orderByDesc('id');
    }
}
