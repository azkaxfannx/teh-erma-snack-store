<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'provider', 'reference', 'transaction_status', 'status_code', 'gross_amount', 'payment_type', 'signature_valid',
    'processed_at', 'result', 'payload', 'ip',
])]
class PaymentNotification extends Model
{
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'signature_valid' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }
}
