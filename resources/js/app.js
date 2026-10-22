import Splide from '@splidejs/splide';
import { daftarKeranjang } from './keranjang';
import { angkaUang, daftarKasir, ketikUang, lewatiTitik } from './kasir';

/*
 * Alpine datang dari salah satu dari dua jalur, tidak pernah dua-duanya: script Livewire di halaman yang punya
 * komponennya (checkout, kasir), atau resources/js/alpine.js di halaman toko lainnya. Store dan magic didaftarkan
 * lewat alpine:init, yang dikirim kedua jalur itu saat start (keduanya sesudah module ini jalan).
 */
const rupiah = (n) => 'Rp' + new Intl.NumberFormat('id-ID').format(Math.round(Number(n) || 0));
window.rupiah = rupiah;
Object.assign(window, { angkaUang, ketikUang, lewatiTitik });

/*
 * Tombol kembali ke atas (heuristic STANDAR BG): tampil sesudah digulir 1,5 tinggi layar, gulir ke puncak (langsung
 * lompat kalau pengguna minta gerak dikurangi), lalu focus pindah ke logo header supaya pengguna keyboard tidak
 * tertinggal di bawah halaman. Deteksi lewat scroll pasif, bukan sentinel absolut yang ikut memperpanjang halaman pendek.
 */
const keAtas = () => ({
    tampil: false,
    ukur() {
        this.tampil = window.scrollY > window.innerHeight * 1.5;
    },
    naik() {
        const halus = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        window.scrollTo({ top: 0, behavior: halus ? 'smooth' : 'instant' });
        const awal = [...document.querySelectorAll('[data-awal-halaman]')].find((el) => el.offsetParent !== null);
        awal?.focus({ preventScroll: true });
    },
});

document.addEventListener('alpine:init', () => {
    window.Alpine.magic('rupiah', () => rupiah);
    window.Alpine.data('keAtas', keAtas);
    daftarKeranjang(window.Alpine);
    daftarKasir(window.Alpine);
});

/*
 * Kolom yang diubah sesudah percobaan kirim: tanda salah dan kalimat error-nya disembunyikan seketika (heuristic
 * STANDAR F butir 4). Kalau masih salah, server menampilkannya lagi di klik kirim berikutnya.
 */
window.bersihkanGalat = (el) => {
    if (!(el instanceof HTMLElement)) return;
    const sasaran = el.getAttribute('aria-invalid') === 'true' ? el : el.closest('[role="radiogroup"][aria-invalid="true"]');
    if (!sasaran) return;
    sasaran.removeAttribute('aria-invalid');
    // style, bukan atribut hidden: kalimat yang dikelola x-show Alpine tetap bisa muncul lagi saat nilainya masih salah
    (sasaran.getAttribute('aria-describedby') || '').split(/\s+/).forEach((id) => {
        const galat = id.startsWith('galat-') ? document.getElementById(id) : null;
        if (galat) galat.style.display = 'none';
    });
};

/*
 * Salin teks ke clipboard, hasilnya true atau false. Clipboard API hanya ada di HTTPS dan browser baru, dan bisa ditolak
 * (in-app browser, izin): tombol hanya boleh menulis "Tersalin" kalau memang tersalin (heuristic H1 dan H9). Dulu tombol
 * salin VA dan resi menulis "Tersalin" sebelum tahu hasilnya.
 */
window.salinTeks = (teks) => (navigator.clipboard?.writeText
    ? navigator.clipboard.writeText(String(teks)).then(() => true, () => false)
    : Promise.resolve(false));

/*
 * Carousel toko. Konfigurasi disalin dari opsi Splide yang terukur di lesserevil.com (bedah 16 Okt 2026):
 * produk = 1 kartu + intip 2rem di HP, 2 kartu mulai 640px; kategori = 1/2/3 kartu dengan intip yang mengecil.
 * Panah memakai markup .splide__arrows di Blade. Titik halaman dimatikan: di rujukan titiknya 0x0 px (tidak terlihat, tapi
 * tetap bisa di-focus keyboard, jadi tidak disalin), sedangkan ul-nya memakan 16 px; ruang itu diganti div h-4 aria-hidden
 * di Blade supaya panah dan tinggi section sama dengan rujukan (bedah 16 Okt 2026).
 */
const CAROUSEL = {
    produk: {
        mediaQuery: 'min',
        perPage: 1,
        perMove: 1,
        pagination: false,
        padding: { right: '2rem' },
        breakpoints: {
            640: { perPage: 2 },
            1024: { type: 'slide', padding: { left: 0, right: '2rem' } },
        },
    },
    kategori: {
        rewind: true,
        arrows: true,
        mediaQuery: 'min',
        perPage: 1,
        perMove: 1,
        pagination: false,
        padding: { right: '2rem' },
        breakpoints: {
            640: { perPage: 2, padding: { right: '3rem' } },
            1024: { perPage: 3, padding: { right: '4rem' } },
            1572: { perPage: 3, padding: { right: '0' } },
        },
    },
    testimoni: {
        mediaQuery: 'min',
        perPage: 1,
        perMove: 1,
        pagination: false,
        padding: { right: '2rem' },
        breakpoints: {
            768: { perPage: 2 },
            1280: { perPage: 3, padding: { right: 0 } },
        },
    },
};

function pasangCarousel(root = document) {
    root.querySelectorAll('[data-carousel]').forEach((el) => {
        if (el.dataset.carouselSiap) return;
        const opsi = CAROUSEL[el.dataset.carousel];
        if (!opsi) return;
        const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        new Splide(el, { ...opsi, speed: reduce ? 0 : 400, i18n: { prev: 'Sebelumnya', next: 'Berikutnya', carousel: 'carousel', slide: 'slide', slideLabel: '%s dari %s' } }).mount();
        el.dataset.carouselSiap = '1';
    });
}

document.addEventListener('DOMContentLoaded', () => pasangCarousel());
document.addEventListener('livewire:navigated', () => pasangCarousel());

/*
 * Layar kasir: gambar QRIS dari qr_string Midtrans langsung di browser (tanpa memuat gambar dari server lain).
 * Pustaka qrcode dimuat saat dipakai saja, supaya halaman toko tidak ikut mengunduhnya.
 */
window.gambarQr = (canvas, teks) => import('qrcode')
    .then(({ default: QRCode }) => QRCode.toCanvas(canvas, teks, { width: 288, margin: 1, errorCorrectionLevel: 'M' }))
    .catch(() => {
        canvas.replaceWith(Object.assign(document.createElement('p'), { textContent: 'QR gagal digambar. Muat ulang layar.' }));
    });
