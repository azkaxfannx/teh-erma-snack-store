<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penjualan semua channel: pelanggan, shift kasir, pesanan, item, pembayaran, dan log notifikasi Midtrans.
 * Order dan payment TIDAK pernah dihapus permanen (PP 80/2019 Pasal 25: data transaksi keuangan disimpan 10 tahun).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // dinormalisasi ke format 628xxxxxxxx (App\Support\Phone)
            $table->string('phone', 20)->nullable()->unique();
            $table->string('email')->nullable();
            // retail, reseller, agent, consignee (App\Enums\CustomerType)
            $table->string('type', 20)->default('retail');
            $table->string('city')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained()->cascadeOnDelete();
            $table->string('label', 40)->nullable();
            $table->string('recipient_name');
            $table->string('recipient_phone', 20);
            $table->string('address_line', 500);
            $table->string('subdistrict')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->unsignedInteger('destination_id')->nullable();
            $table->string('destination_label')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create('pos_shifts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->timestamp('opened_at');
            $table->unsignedInteger('opening_cash')->default(0);
            $table->timestamp('closed_at')->nullable();
            $table->integer('expected_cash')->nullable();
            $table->integer('counted_cash')->nullable();
            $table->integer('difference')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'closed_at']);
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            // web, whatsapp, pos, offline, marketplace, reseller, consignment (App\Enums\OrderChannel)
            $table->string('channel', 20)->default('web');
            // App\Enums\OrderStatus
            $table->string('status', 30)->default('pending_payment');
            // delivery, pickup
            $table->string('fulfillment', 20)->default('delivery');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name');
            $table->string('customer_phone', 20)->nullable();
            $table->string('customer_email')->nullable();

            $table->string('recipient_name')->nullable();
            $table->string('recipient_phone', 20)->nullable();
            $table->string('address_line', 500)->nullable();
            $table->string('subdistrict')->nullable();
            $table->string('district')->nullable();
            $table->string('city')->nullable();
            $table->string('province')->nullable();
            $table->string('postal_code', 10)->nullable();
            $table->unsignedInteger('destination_id')->nullable();
            $table->string('destination_label')->nullable();

            $table->string('courier_code', 30)->nullable();
            $table->string('courier_name', 80)->nullable();
            $table->string('courier_service', 80)->nullable();
            $table->string('courier_etd', 40)->nullable();
            $table->unsignedInteger('total_weight_gram')->default(0);
            $table->string('tracking_number', 60)->nullable();

            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('discount')->default(0);
            $table->unsignedInteger('shipping_cost')->default(0);
            $table->unsignedInteger('total')->default(0);

            $table->text('notes')->nullable();
            $table->text('admin_notes')->nullable();
            $table->foreignId('warehouse_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('pos_shift_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            // token acak untuk link status pesanan tamu, supaya nomor pesanan saja tidak cukup membuka data pembeli
            $table->string('access_token', 64)->unique();

            $table->timestamp('payment_due_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('cancel_reason')->nullable();
            // penanda idempoten: stok sudah direservasi, sudah dikeluarkan, sudah dilepas
            $table->timestamp('stock_reserved_at')->nullable();
            $table->timestamp('stock_committed_at')->nullable();
            $table->timestamp('stock_released_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
            $table->index(['channel', 'created_at']);
            $table->index('customer_phone');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku', 40)->nullable();
            $table->string('name');
            $table->unsignedInteger('price');
            $table->unsignedInteger('qty');
            $table->unsignedInteger('line_total');
            $table->unsignedInteger('weight_gram')->default(0);
            // HPP per pcs saat terjual (diisi dari batch produksi terakhir kalau ada)
            $table->decimal('cost_price', 12, 2)->nullable();
            $table->timestamps();
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            // midtrans_snap, midtrans_qris, cash, bank_transfer, cod (App\Enums\PaymentMethod)
            $table->string('method', 30);
            // order_id yang dikirim ke Midtrans (unik per percobaan, contoh TES-261016-0001-1)
            $table->string('reference', 60)->nullable()->unique();
            $table->unsignedSmallInteger('attempt')->default(1);
            // App\Enums\PaymentStatus
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('amount');
            $table->unsignedInteger('fee')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->string('snap_token', 100)->nullable();
            $table->string('redirect_url', 500)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->string('payment_channel', 40)->nullable();
            $table->string('va_number', 60)->nullable();
            $table->text('qr_string')->nullable();
            $table->string('qr_url', 500)->nullable();
            $table->unsignedInteger('cash_received')->nullable();
            $table->unsignedInteger('change_amount')->nullable();
            $table->string('proof_path')->nullable();
            $table->string('notes')->nullable();
            $table->json('raw')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('payment_notifications', function (Blueprint $table) {
            $table->id();
            $table->string('provider', 20)->default('midtrans');
            $table->string('reference', 60)->nullable()->index();
            $table->string('transaction_status', 30)->nullable();
            $table->string('status_code', 10)->nullable();
            $table->string('gross_amount', 30)->nullable();
            $table->string('payment_type', 40)->nullable();
            $table->boolean('signature_valid')->default(false);
            $table->timestamp('processed_at')->nullable();
            $table->string('result')->nullable();
            $table->json('payload');
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_notifications');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('pos_shifts');
        Schema::dropIfExists('customer_addresses');
        Schema::dropIfExists('customers');
    }
};
