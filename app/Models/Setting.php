<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Satu baris per kunci; nilai disimpan sebagai JSON supaya angka, boolean, dan daftar tetap utuh. Akses lewat App\Support\Settings. */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    protected function casts(): array
    {
        return ['value' => 'json'];
    }
}
