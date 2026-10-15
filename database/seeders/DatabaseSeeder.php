<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed data awal toko. Akun pemilik dibuat terpisah lewat `php artisan toko:buat-pemilik` supaya password
     * tidak pernah tersimpan di repo atau .env.
     */
    public function run(): void
    {
        $this->call([
            StoreSeeder::class,
            ContentSeeder::class,
        ]);
    }
}
