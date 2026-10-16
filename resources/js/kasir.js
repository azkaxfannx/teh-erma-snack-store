/*
 * Layar jual kasir (heuristic STANDAR BF): saring kategori, cari, tambah, kurang, dan total dihitung di browser dari
 * data produk yang dirender sekali (KasirPage::produkData). Keranjang baru dikirim ke server saat Tunai atau QRIS
 * ditekan; stok dan harga dicek ulang di sana.
 */
export function daftarKasir(Alpine) {
    Alpine.data('kasirJual', ({ produk, keranjang, batasStok }) => ({
        produk,
        batasStok,
        // urutan baris = urutan ditambah (objek JS mengurutkan kunci angka, jadi pakai array)
        baris: Object.entries(keranjang || {}).map(([id, qty]) => ({ id: Number(id), qty: Number(qty) })),
        kategori: null,
        cari: '',
        pesan: null,

        get peta() {
            return Object.fromEntries(this.produk.map((p) => [p.id, p]));
        },
        cocok(id) {
            const p = this.peta[id];
            const q = this.cari.trim().toLowerCase();
            return (this.kategori === null || p.kategori === this.kategori)
                && (q === '' || p.nama.toLowerCase().includes(q) || (p.sku || '').toLowerCase().includes(q));
        },
        get jumlahTampil() {
            return this.produk.filter((p) => this.cocok(p.id)).length;
        },
        jumlah(id) {
            return this.baris.find((b) => b.id === id)?.qty ?? 0;
        },
        habis(id) {
            return this.batasStok && this.jumlah(id) >= this.peta[id].stok;
        },
        tambah(id) {
            const p = this.peta[id];
            if (this.habis(id)) {
                this.pesan = p.stok > 0 ? `Stok ${p.nama} tinggal ${p.stok}.` : `Stok ${p.nama} habis.`;
                return;
            }
            this.pesan = null;
            const b = this.baris.find((x) => x.id === id);
            if (b) b.qty += 1;
            else this.baris.push({ id, qty: 1 });
        },
        kurang(id) {
            const b = this.baris.find((x) => x.id === id);
            if (!b) return;
            this.pesan = null;
            b.qty -= 1;
            if (b.qty <= 0) this.baris = this.baris.filter((x) => x.id !== id);
        },
        kosongkan() {
            this.baris = [];
            this.pesan = null;
        },
        get rincian() {
            return this.baris.map((b) => ({ ...this.peta[b.id], qty: b.qty, total: this.peta[b.id].harga * b.qty }));
        },
        get total() {
            return this.rincian.reduce((n, r) => n + r.total, 0);
        },
        get kosong() {
            return this.baris.length === 0;
        },
        bayar(metode) {
            if (this.kosong) return;
            this.$wire.checkout(metode, Object.fromEntries(this.baris.map((b) => [b.id, b.qty])));
        },
    }));
}

/*
 * Kolom uang (heuristic 4b): huruf ditolak saat diketik atau di-paste, titik ribuan muncul sendiri, caret tetap di
 * tempatnya, dan Backspace tepat sesudah titik menghapus angka di depannya. Nilai yang disimpan angka bulat tanpa titik.
 */
export const angkaUang = (n) => (n === null || n === undefined || n === '' ? '' : new Intl.NumberFormat('id-ID').format(Number(n)));

export function ketikUang(el) {
    const caret = el.selectionStart ?? el.value.length;
    const digitSebelum = el.value.slice(0, caret).replace(/\D/g, '').length;
    const digit = el.value.replace(/\D/g, '').replace(/^0+(?=\d)/, '').slice(0, 12);
    const teks = digit === '' ? '' : angkaUang(digit);
    el.value = teks;
    let i = 0;
    let n = 0;
    while (i < teks.length && n < digitSebelum) {
        if (/\d/.test(teks[i])) n += 1;
        i += 1;
    }
    el.setSelectionRange(i, i);
    return digit === '' ? null : Number(digit);
}

export function lewatiTitik(event) {
    const el = event.target;
    if (el.selectionStart !== el.selectionEnd) return;
    const c = el.selectionStart;
    if (event.key === 'Backspace' && c > 0 && el.value[c - 1] === '.') el.setSelectionRange(c - 1, c - 1);
    if (event.key === 'Delete' && el.value[c] === '.') el.setSelectionRange(c + 1, c + 1);
}
