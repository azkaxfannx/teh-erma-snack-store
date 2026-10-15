<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Perangkat (soundbox, tablet kasir), event suara, pengaturan toko, halaman yang bisa diedit dari panel,
 * FAQ, testimoni (hanya yang asli, tampil kalau ada), pendaftaran reseller, dan jejak audit.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // soundbox, kasir (App\Enums\DeviceType)
            $table->string('type', 20)->default('soundbox');
            // sha256 dari token perangkat; token aslinya hanya ditampilkan sekali saat dibuat
            $table->string('token_hash', 64)->unique();
            $table->string('token_hint', 8)->nullable();
            $table->boolean('announce_web')->default(true);
            $table->boolean('announce_qris')->default(true);
            $table->boolean('announce_cash')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_seen_at')->nullable();
            $table->string('last_ip', 45)->nullable();
            $table->string('user_agent', 300)->nullable();
            $table->timestamps();
        });

        Schema::create('sound_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payment_id')->nullable()->unique()->constrained()->nullOnDelete();
            // web, qris, cash, test (App\Enums\SoundKind)
            $table->string('kind', 20);
            $table->unsignedInteger('amount')->default(0);
            $table->string('text', 300);
            $table->timestamps();
        });

        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('key', 80)->unique();
            $table->longText('value')->nullable();
            $table->timestamps();
        });

        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('title');
            $table->string('excerpt', 500)->nullable();
            $table->longText('body');
            $table->string('meta_description', 320)->nullable();
            // info, legal (kelompok link di footer)
            $table->string('footer_group', 20)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question');
            $table->text('answer');
            $table->string('group', 40)->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('city')->nullable();
            $table->text('body');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->string('source', 40)->nullable();
            $table->string('photo')->nullable();
            $table->integer('sort_order')->default(0);
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('reseller_applications', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('phone', 20);
            $table->string('email')->nullable();
            $table->string('city');
            $table->string('business_type', 60)->nullable();
            $table->string('sales_channel', 120)->nullable();
            $table->text('message')->nullable();
            // new, contacted, approved, rejected
            $table->string('status', 20)->default('new');
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('admin_notes')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('action', 60);
            $table->nullableMorphs('subject');
            $table->string('description', 500)->nullable();
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('reseller_applications');
        Schema::dropIfExists('testimonials');
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('settings');
        Schema::dropIfExists('sound_events');
        Schema::dropIfExists('devices');
    }
};
