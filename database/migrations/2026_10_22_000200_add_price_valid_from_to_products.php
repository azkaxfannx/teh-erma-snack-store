<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tanggal mulai harga berlaku, untuk Offer.validFrom di data terstruktur (Search Console 22 Okt 2026, Merchant listings:
 * Missing field "validFrom" (in "offers")). Diisi model saat produk dibuat dan tiap harga berubah. Data lama diisi
 * updated_at: riwayat harga tidak pernah dicatat, dan harga yang tayang PASTI sudah berlaku paling tidak sejak perubahan
 * terakhir produknya, jadi tanggal itu batas bawah yang jujur.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('products', 'price_valid_from')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->timestamp('price_valid_from')->nullable()->after('compare_at_price');
            });
        }

        DB::table('products')->whereNull('price_valid_from')
            ->update(['price_valid_from' => DB::raw('COALESCE(updated_at, created_at)')]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('products', 'price_valid_from')) {
            Schema::table('products', function (Blueprint $table): void {
                $table->dropColumn('price_valid_from');
            });
        }
    }
};
