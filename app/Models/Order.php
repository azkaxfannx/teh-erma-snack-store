<?php

namespace App\Models;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable([
    'code', 'channel', 'status', 'fulfillment', 'customer_id', 'customer_name', 'customer_phone', 'customer_email',
    'recipient_name', 'recipient_phone', 'address_line', 'subdistrict', 'district', 'city', 'province',
    'postal_code', 'destination_id', 'destination_label', 'courier_code', 'courier_name', 'courier_service',
    'courier_etd', 'total_weight_gram', 'tracking_number', 'subtotal', 'discount', 'shipping_cost', 'total',
    'notes', 'admin_notes', 'warehouse_id', 'pos_shift_id', 'created_by', 'access_token', 'payment_due_at',
    'paid_at', 'processed_at', 'shipped_at', 'completed_at', 'cancelled_at', 'cancel_reason',
    'stock_reserved_at', 'stock_committed_at', 'stock_released_at',
])]
class Order extends Model
{
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Order $order): void {
            $order->access_token ??= Str::random(40);
        });
    }

    protected function casts(): array
    {
        return [
            'channel' => OrderChannel::class,
            'status' => OrderStatus::class,
            'fulfillment' => Fulfillment::class,
            'subtotal' => 'integer',
            'discount' => 'integer',
            'shipping_cost' => 'integer',
            'total' => 'integer',
            'payment_due_at' => 'datetime',
            'paid_at' => 'datetime',
            'processed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'stock_reserved_at' => 'datetime',
            'stock_committed_at' => 'datetime',
            'stock_released_at' => 'datetime',
        ];
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    /** HP app belanja yang pernah membuka halaman pesanan ini (penerima push kabar status). */
    public function pushDevices(): BelongsToMany
    {
        return $this->belongsToMany(PushDevice::class, 'order_push_device')->withPivot('created_at');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function posShift(): BelongsTo
    {
        return $this->belongsTo(PosShift::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function isPaid(): bool
    {
        return $this->status->isPaidLike();
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /** Pembeli boleh menulis ulasan dari halaman pesanannya: pesanan web yang sudah dikirim atau selesai. */
    public function canBeReviewed(): bool
    {
        return $this->channel === OrderChannel::Web && in_array($this->status, [OrderStatus::Shipped, OrderStatus::Completed], true);
    }

    /** @return list<int> produk di pesanan ini yang masih ada di toko dan belum diulas */
    public function reviewableProductIds(): array
    {
        $diulas = $this->reviews()->pluck('product_id')->all();

        // relasi product memakai withTrashed (riwayat pesanan tetap utuh), jadi produk yang sudah dihapus dibuang di sini:
        // halamannya tidak tayang, ulasannya tidak akan terbaca siapa pun
        return $this->items()->whereNotNull('product_id')
            ->whereHas('product', fn ($q) => $q->withoutTrashed())
            ->pluck('product_id')->unique()->diff($diulas)->map(fn ($id): int => (int) $id)->values()->all();
    }

    public function paidPayment(): ?Payment
    {
        return $this->payments->firstWhere('status', PaymentStatus::Paid);
    }

    /** Link status pesanan untuk pembeli tamu (nomor pesanan + token acak). */
    public function statusUrl(): string
    {
        return route('order.show', ['code' => $this->code, 'token' => $this->access_token]);
    }

    public function fullAddress(): string
    {
        return collect([
            $this->address_line,
            $this->subdistrict,
            $this->district,
            $this->city,
            $this->province,
            $this->postal_code,
        ])->filter()->implode(', ');
    }

    public function itemCount(): int
    {
        return (int) $this->items->sum('qty');
    }
}
