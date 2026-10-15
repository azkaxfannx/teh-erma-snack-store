<?php

namespace App\Models;

use App\Enums\ResellerApplicationStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'name', 'phone', 'email', 'city', 'business_type', 'sales_channel', 'message', 'status', 'customer_id',
    'handled_by', 'admin_notes', 'ip',
])]
class ResellerApplication extends Model
{
    protected function casts(): array
    {
        return ['status' => ResellerApplicationStatus::class];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
