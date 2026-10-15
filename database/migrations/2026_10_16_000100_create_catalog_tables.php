<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog: kategori, produk, dan izin edar per produk (P-IRT, halal).
 * Satu varian rasa atau kemasan = satu baris produk (satu SKU), sesuai aturan satu nomor P-IRT per varian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku', 40)->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('tagline')->nullable();
            $table->longText('description')->nullable();
            $table->text('ingredients')->nullable();
            $table->json('allergens')->nullable();
            $table->string('may_contain')->nullable();
            $table->string('storage_instructions')->nullable();
            $table->unsignedInteger('net_weight_gram')->nullable();
            // berat kirim per pcs (isi + kemasan), dasar ongkir
            $table->unsignedInteger('weight_gram')->default(250);
            $table->decimal('length_cm', 6, 1)->nullable();
            $table->decimal('width_cm', 6, 1)->nullable();
            $table->decimal('height_cm', 6, 1)->nullable();
            $table->unsignedInteger('price');
            $table->unsignedInteger('compare_at_price')->nullable();
            $table->unsignedSmallInteger('shelf_life_days')->nullable();
            $table->string('image')->nullable();
            $table->json('gallery')->nullable();
            $table->boolean('is_active')->default(true);
            $table->boolean('is_featured')->default(false);
            $table->integer('sort_order')->default(0);
            $table->unsignedInteger('min_stock')->default(5);
            $table->string('seo_title')->nullable();
            $table->string('seo_description', 320)->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['is_active', 'sort_order']);
        });

        Schema::create('product_permits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            // pirt, halal, bpom_md (App\Enums\PermitType)
            $table->string('type', 20);
            $table->string('number', 80);
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('file')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_permits');
        Schema::dropIfExists('products');
        Schema::dropIfExists('categories');
    }
};
