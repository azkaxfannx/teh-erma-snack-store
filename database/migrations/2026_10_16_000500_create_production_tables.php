<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 2: supplier, bahan baku dan kemasan, resep (BOM), produksi per batch dengan HPP, dan belanja.
 * Jumlah bahan memakai decimal (gram, ml, pcs), uang tetap integer rupiah kecuali harga rata-rata per satuan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // producer, distributor, market (App\Enums\SupplierType)
            $table->string('type', 20)->default('distributor');
            $table->string('phone', 20)->nullable();
            $table->string('address', 500)->nullable();
            // surat persetujuan kemas ulang dari produsen asal (PerBPOM 4/2024 Pasal 6)
            $table->string('repack_approval_file')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('materials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // ingredient, packaging (App\Enums\MaterialType)
            $table->string('type', 20)->default('ingredient');
            // satuan pakai: gram, ml, pcs
            $table->string('unit', 20)->default('gram');
            $table->decimal('stock', 14, 3)->default(0);
            // harga rata-rata tertimbang per satuan pakai
            $table->decimal('avg_cost', 14, 4)->default(0);
            $table->decimal('min_stock', 14, 3)->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('material_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            // satuan beli: karung, kg, bal, pak
            $table->string('name', 30);
            // isi satu satuan beli dalam satuan pakai (contoh 1 karung = 25000 gram)
            $table->decimal('factor', 14, 3);
            $table->timestamps();
        });

        Schema::create('material_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('material_id')->constrained()->cascadeOnDelete();
            // purchase, production, adjust (App\Enums\MaterialMovementType)
            $table->string('type', 20);
            $table->decimal('qty_change', 14, 3);
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->decimal('stock_after', 14, 3);
            $table->decimal('avg_cost_after', 14, 4);
            $table->nullableMorphs('reference');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('note')->nullable();
            $table->timestamps();
        });

        Schema::create('recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            // hasil jadi per batch dalam pcs (sesudah susut)
            $table->unsignedInteger('yield_qty');
            $table->unsignedInteger('labor_cost')->default(0);
            $table->unsignedInteger('overhead_cost')->default(0);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('recipe_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('recipe_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained();
            $table->decimal('qty', 14, 3);
            // batch (per adonan) atau pcs (per kemasan jadi, contoh plastik dan stiker)
            $table->string('basis', 10)->default('batch');
            $table->timestamps();
        });

        Schema::create('productions', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('recipe_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('warehouse_id')->constrained();
            $table->decimal('batches', 8, 2)->default(1);
            $table->unsignedInteger('planned_qty')->default(0);
            $table->unsignedInteger('actual_qty')->default(0);
            $table->date('produced_at');
            $table->date('expires_at')->nullable();
            $table->unsignedInteger('material_cost')->default(0);
            $table->unsignedInteger('labor_cost')->default(0);
            $table->unsignedInteger('overhead_cost')->default(0);
            $table->unsignedInteger('total_cost')->default(0);
            $table->decimal('unit_cost', 12, 2)->default(0);
            // draft, posted
            $table->string('status', 20)->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('production_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('production_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->constrained();
            $table->decimal('qty', 14, 3);
            $table->decimal('unit_cost', 14, 4)->default(0);
            $table->unsignedInteger('line_cost')->default(0);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->foreignId('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('supplier_name')->nullable();
            $table->date('purchased_at');
            $table->unsignedInteger('subtotal')->default(0);
            $table->unsignedInteger('other_cost')->default(0);
            $table->unsignedInteger('total')->default(0);
            // paid, unpaid, partial
            $table->string('payment_status', 20)->default('paid');
            $table->unsignedInteger('paid_amount')->default(0);
            $table->string('receipt_photo')->nullable();
            // draft, posted
            $table->string('status', 20)->default('draft');
            $table->timestamp('posted_at')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('material_id')->nullable()->constrained()->nullOnDelete();
            // barang jadi yang dibeli lalu dikemas ulang langsung masuk stok produk
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('description')->nullable();
            $table->decimal('qty', 14, 3);
            $table->string('unit_name', 30)->nullable();
            $table->decimal('unit_factor', 14, 3)->default(1);
            $table->unsignedInteger('unit_price');
            $table->unsignedInteger('line_total');
            // ketertelusuran barang kemas ulang (PerBPOM 4/2024 Pasal 6)
            $table->date('expires_at')->nullable();
            $table->string('origin_permit_number', 80)->nullable();
            $table->text('origin_ingredients')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_items');
        Schema::dropIfExists('purchases');
        Schema::dropIfExists('production_items');
        Schema::dropIfExists('productions');
        Schema::dropIfExists('recipe_items');
        Schema::dropIfExists('recipes');
        Schema::dropIfExists('material_movements');
        Schema::dropIfExists('material_units');
        Schema::dropIfExists('materials');
        Schema::dropIfExists('suppliers');
    }
};
