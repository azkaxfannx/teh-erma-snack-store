<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ulasan pembeli per produk. Hanya dari pesanan web yang sudah dikirim atau selesai (lewat halaman pesanan bertoken), satu
 * ulasan per produk per pesanan, dan baru tayang sesudah disetujui admin. Sumber aggregateRating dan review di data
 * terstruktur Product: Google mensyaratkan rating "sourced directly from users" dan terlihat di halamannya.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('author_name', 60);
            $table->unsignedTinyInteger('rating');
            $table->text('body')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'product_id']);
            $table->index(['product_id', 'is_published']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
