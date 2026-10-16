import collapse from '@alpinejs/collapse';
import focus from '@alpinejs/focus';
import Alpine from 'alpinejs';

/*
 * Alpine untuk halaman toko TANPA komponen Livewire. Halaman yang punya komponen Livewire (checkout, kasir) memakai
 * Alpine bawaan script Livewire (versi sama, 3.17.4) dan tidak memuat file ini, jadi tidak pernah ada dua Alpine.
 * Script Livewire 262 KB (86 KB gzip) tidak lagi dimuat di beranda, katalog, produk, dan halaman info.
 *
 * Dimuat SESUDAH app.js (urutan @vite di layout), jadi listener alpine:init di app.js (store keranjang, magic $rupiah,
 * komponen kasir) sudah terpasang saat Alpine.start() mengirim event itu.
 */
// pengaman: kalau halaman ternyata punya script Livewire (sudah jalan lebih dulu), Alpine-nya yang dipakai
if (!window.Livewire) {
    Alpine.plugin(focus);
    Alpine.plugin(collapse);
    window.Alpine = Alpine;
    Alpine.start();
}
