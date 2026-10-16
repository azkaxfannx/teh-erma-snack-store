import Splide from '@splidejs/splide';

/*
 * Carousel toko. Konfigurasi disalin dari opsi Splide yang terukur di lesserevil.com (bedah 16 Okt 2026):
 * produk = 1 kartu + intip 2rem di HP, 2 kartu mulai 640px; kategori = 1/2/3 kartu dengan intip yang mengecil.
 * Panah memakai markup .splide__arrows di Blade, titik halaman dimatikan seperti rujukan.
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
