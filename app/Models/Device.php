<?php

namespace App\Models;

use App\Enums\DeviceType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'type', 'token_hash', 'token_hint', 'announce_web', 'announce_qris', 'announce_cash', 'is_active',
    'last_seen_at', 'last_ip', 'user_agent',
])]
#[Hidden(['token_hash'])]
class Device extends Model
{
    protected function casts(): array
    {
        return [
            'type' => DeviceType::class,
            'announce_web' => 'boolean',
            'announce_qris' => 'boolean',
            'announce_cash' => 'boolean',
            'is_active' => 'boolean',
            'last_seen_at' => 'datetime',
        ];
    }

    /** Buat token baru; token asli hanya dikembalikan sekali, yang disimpan hanya hash-nya. */
    public function issueToken(): string
    {
        $token = 'sbx_'.Str::random(40);
        $this->forceFill([
            'token_hash' => hash('sha256', $token),
            'token_hint' => substr($token, -4),
        ])->save();

        return $token;
    }

    public static function findByToken(?string $token): ?self
    {
        if (! $token) {
            return null;
        }

        return static::query()
            ->where('token_hash', hash('sha256', $token))
            ->where('is_active', true)
            ->first();
    }

    /** Dianggap terputus kalau tidak ada heartbeat lebih dari 60 detik. */
    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gt(now()->subSeconds(60));
    }

    public function wantsKind(string $kind): bool
    {
        return match ($kind) {
            'web' => $this->announce_web,
            'qris' => $this->announce_qris,
            'cash' => $this->announce_cash,
            default => true,
        };
    }
}
