<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * HP yang menerima push notification (Firebase Cloud Messaging) dari tiga app Android. Token FCM datang dari cookie
 * `teherma_push` yang diset app di WebView-nya (App\Support\PerangkatPush), jadi tiap request halaman sudah membawanya:
 *  - app admin dan kasir: perangkat ikut akun yang sedang login (user_id), kosong lagi begitu keluar;
 *  - app belanja: tanpa akun, perangkat ditautkan ke pesanan yang halamannya dibuka di app itu (order_push_device).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_devices', function (Blueprint $table): void {
            $table->id();
            // token registrasi FCM (sekitar 160 karakter, dokumentasi tidak menjamin batasnya)
            $table->string('token', 512)->unique();
            $table->string('app', 10);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index(['app', 'user_id']);
        });

        Schema::create('order_push_device', function (Blueprint $table): void {
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('push_device_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->primary(['order_id', 'push_device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_push_device');
        Schema::dropIfExists('push_devices');
    }
};
