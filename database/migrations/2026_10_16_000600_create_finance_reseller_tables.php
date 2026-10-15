<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 3: harga bertingkat reseller, titip jual (konsinyasi), kas dan rekening, dan setoran PPh final UMKM.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('price_tiers', function (Blueprint $table) {
            $table->id();
            // null = berlaku untuk semua produk
            $table->foreignId('product_id')->nullable()->constrained()->cascadeOnDelete();
            // reseller, agent (App\Enums\CustomerType)
            $table->string('customer_type', 20);
            $table->unsignedInteger('min_qty')->default(1);
            // salah satu: harga pas per pcs, atau potongan persen dari harga ecer
            $table->unsignedInteger('price')->nullable();
            $table->decimal('discount_percent', 5, 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['customer_type', 'is_active']);
        });

        Schema::create('consignments', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('customer_id')->constrained();
            $table->foreignId('warehouse_id')->constrained();
            $table->date('consigned_at');
            $table->date('due_at')->nullable();
            // open, settled, cancelled
            $table->string('status', 20)->default('open');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('consignment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('consignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained();
            $table->unsignedInteger('qty_consigned');
            $table->unsignedInteger('qty_sold')->default(0);
            $table->unsignedInteger('qty_returned')->default(0);
            // harga titip per pcs yang ditagih ke toko
            $table->unsignedInteger('price');
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('cash_accounts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // cash, bank, midtrans (App\Enums\CashAccountType)
            $table->string('type', 20)->default('cash');
            $table->string('account_number', 40)->nullable();
            $table->integer('opening_balance')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('cash_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // income, expense
            $table->string('type', 10);
            // kategori sistem (penjualan, belanja bahan) tidak boleh dihapus dari panel
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('cash_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cash_account_id')->constrained();
            $table->foreignId('cash_category_id')->nullable()->constrained()->nullOnDelete();
            // in, out, transfer
            $table->string('type', 10);
            $table->unsignedInteger('amount');
            $table->date('occurred_at');
            $table->string('description')->nullable();
            $table->nullableMorphs('reference');
            // tujuan untuk transfer antar akun
            $table->foreignId('counter_account_id')->nullable()->constrained('cash_accounts')->nullOnDelete();
            // prive: uang usaha yang dipakai pribadi
            $table->boolean('is_owner_draw')->default(false);
            $table->string('proof')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->index(['cash_account_id', 'occurred_at']);
        });

        Schema::create('tax_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->unsignedBigInteger('gross_revenue')->default(0);
            $table->unsignedBigInteger('taxable_base')->default(0);
            $table->unsignedBigInteger('tax_amount')->default(0);
            $table->date('paid_at')->nullable();
            $table->string('receipt_number', 60)->nullable();
            $table->string('receipt_file')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['year', 'month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_payments');
        Schema::dropIfExists('cash_transactions');
        Schema::dropIfExists('cash_categories');
        Schema::dropIfExists('cash_accounts');
        Schema::dropIfExists('consignment_items');
        Schema::dropIfExists('consignments');
        Schema::dropIfExists('price_tiers');
    }
};
