<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Support\ImageVariants;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Isi varian 600 dan 800 px (ImageVariants::WIDTHS) untuk semua foto produk yang belum punya (foto lama sebelum varian
 * otomatis ada, varian lebar baru, atau varian yang terhapus). Aman dijalankan berulang: varian yang sudah ada dilewati.
 * Angka di output dihitung per varian (satu foto 1200 px = 2 varian).
 */
#[Signature('toko:varian-gambar')]
#[Description('Buat varian 600 dan 800 px foto produk yang belum punya')]
class BuildImageVariants extends Command
{
    public function handle(): int
    {
        $made = $skipped = 0;
        foreach (Product::withTrashed()->get(['id', 'image', 'gallery']) as $product) {
            foreach (array_filter([$product->image, ...($product->gallery ?? [])]) as $path) {
                foreach (ImageVariants::WIDTHS as $width) {
                    ImageVariants::ensure($path, $width) ? $made++ : $skipped++;
                }
            }
        }
        $this->info("varian ada atau dibuat: {$made}, dilewati (foto tidak ada atau sudah kecil): {$skipped}");

        return self::SUCCESS;
    }
}
