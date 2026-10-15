<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'customer_id', 'label', 'recipient_name', 'recipient_phone', 'address_line', 'subdistrict', 'district', 'city',
    'province', 'postal_code', 'destination_id', 'destination_label', 'is_default',
])]
class CustomerAddress extends Model
{
    protected function casts(): array
    {
        return ['is_default' => 'boolean'];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    protected static function booted(): void
    {
        static::saving(function (CustomerAddress $address): void {
            if ($address->is_default && $address->customer_id) {
                $query = static::query()
                    ->where('customer_id', $address->customer_id)
                    ->where('is_default', true);

                if ($address->exists) {
                    $query->whereKeyNot($address->getKey());
                }

                $query->update(['is_default' => false]);
            }
        });
    }
}
