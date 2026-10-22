<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Satu HP yang menerima push notification dari app Teh Erma (lihat migration push_devices).
 *
 * @property string $token
 * @property string $app belanja, admin, atau kasir
 */
#[Fillable(['token', 'app', 'user_id', 'last_seen_at'])]
class PushDevice extends Model
{
    protected function casts(): array
    {
        return [
            'last_seen_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function orders(): BelongsToMany
    {
        return $this->belongsToMany(Order::class, 'order_push_device')->withPivot('created_at');
    }
}
