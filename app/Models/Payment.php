<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'order_id', 'method', 'reference', 'attempt', 'status', 'amount', 'fee', 'expires_at', 'paid_at', 'snap_token',
    'redirect_url', 'payment_type', 'payment_channel', 'va_number', 'qr_string', 'qr_url', 'cash_received',
    'change_amount', 'proof_path', 'notes', 'raw', 'created_by',
])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'method' => PaymentMethod::class,
            'status' => PaymentStatus::class,
            'amount' => 'integer',
            'fee' => 'integer',
            'attempt' => 'integer',
            'expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'raw' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function soundEvent(): HasOne
    {
        return $this->hasOne(SoundEvent::class);
    }

    public function isPending(): bool
    {
        return $this->status === PaymentStatus::Pending;
    }

    /** Label metode yang dilihat pembeli, contoh "QRIS", "BCA Virtual Account", "Tunai". */
    public function channelLabel(): string
    {
        $type = $this->payment_type;
        $channel = $this->payment_channel ? strtoupper($this->payment_channel) : null;

        return match (true) {
            $this->method === PaymentMethod::Cash => 'Tunai',
            $this->method === PaymentMethod::MidtransQris, $type === 'qris' => 'QRIS',
            $type === 'bank_transfer', $type === 'echannel' => trim(($channel ?? 'Bank').' Virtual Account'),
            $type === 'gopay' => 'GoPay',
            $type === 'shopeepay' => 'ShopeePay',
            $type === 'credit_card' => 'Kartu kredit',
            $type === 'cstore' => $channel === 'INDOMARET' ? 'Indomaret' : 'Alfamart',
            $type !== null => ucwords(str_replace('_', ' ', $type)),
            default => $this->method->getLabel(),
        };
    }
}
