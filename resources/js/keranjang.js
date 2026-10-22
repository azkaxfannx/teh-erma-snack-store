/*
 * Keranjang di browser (heuristic STANDAR BF): tambah, ubah jumlah, dan hapus langsung mengubah tampilan tanpa
 * menunggu server. Keadaan lengkapnya dikirim ke server di belakang (PUT /keranjang), ditunda JEDA ms supaya klik
 * beruntun jadi satu request. Server tetap sumber kebenaran: produk yang tidak dijual dan jumlah di atas stok dicek di
 * sana, dan jawabannya menggantikan isi store selama tidak ada perubahan baru yang belum terkirim.
 *
 * Keadaan awal: window.__keranjang (Cart::payload() di layout toko). Harga di browser = harga dari server (OrderPricing),
 * jadi subtotal yang tampil sama dengan yang dihitung checkout.
 */
const JEDA = 350;

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

function kirimGa(name, data) {
    window.dispatchEvent(new CustomEvent('ga-event', { detail: { name, data } }));
}

function gaItem(item, qty) {
    return { currency: 'IDR', value: item.harga * qty, items: [{ ...item.ga, price: item.harga, quantity: qty }] };
}

export function daftarKeranjang(Alpine) {
    const awal = window.__keranjang ?? { items: [], url: '/keranjang' };

    Alpine.store('keranjang', {
        items: awal.items ?? [],
        url: awal.url ?? '/keranjang',
        terbuka: false,
        pesan: null,
        gagal: false,
        urutan: 0,
        tersimpan: 0,
        jalan: null,
        timer: null,

        get jumlah() {
            return this.items.reduce((n, i) => n + i.qty, 0);
        },
        get subtotal() {
            return this.items.reduce((n, i) => n + i.qty * i.harga, 0);
        },
        get kosong() {
            return this.items.length === 0;
        },
        get menunggu() {
            return this.urutan !== this.tersimpan;
        },

        buka() {
            this.terbuka = true;
        },
        tutup() {
            this.terbuka = false;
        },

        /** produk: hasil Cart::itemData() dari server, qty: jumlah yang ditambahkan */
        tambah(produk, qty = 1) {
            const tambahan = Math.max(1, parseInt(qty, 10) || 1);
            let item = this.items.find((i) => i.id === produk.id);
            const sebelum = item ? item.qty : 0;
            const maks = produk.maks;
            this.pesan = null;
            this.terbuka = true;
            if (maks <= 0) {
                this.pesan = `Stok ${produk.nama} sedang habis.`;
                return;
            }
            let target = sebelum + tambahan;
            if (target > maks) {
                target = maks;
                this.pesan = `Stok ${produk.nama} tinggal ${maks}.`;
            }
            if (!item) {
                item = { ...produk, qty: 0 };
                this.items.push(item);
                item = this.items[this.items.length - 1];
            }
            item.maks = maks;
            item.qty = target;
            if (target > sebelum) kirimGa('add_to_cart', gaItem(item, target - sebelum));
            this.berubah();
        },

        naik(id) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            if (item.qty >= item.maks) {
                this.pesan = `Stok ${item.nama} tinggal ${item.maks}.`;
                return;
            }
            this.pesan = null;
            item.qty += 1;
            kirimGa('add_to_cart', gaItem(item, 1));
            this.berubah();
        },

        turun(id) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            if (item.qty <= 1) {
                this.hapus(id);
                return;
            }
            this.pesan = null;
            item.qty -= 1;
            kirimGa('remove_from_cart', gaItem(item, 1));
            this.berubah();
        },

        hapus(id) {
            const item = this.items.find((i) => i.id === id);
            if (!item) return;
            this.pesan = null;
            this.items = this.items.filter((i) => i.id !== id);
            kirimGa('remove_from_cart', gaItem(item, item.qty));
            this.berubah();
        },

        berubah() {
            this.urutan += 1;
            clearTimeout(this.timer);
            this.timer = setTimeout(() => this.simpan(), JEDA);
        },

        async simpan() {
            clearTimeout(this.timer);
            if (this.jalan) {
                await this.jalan;
            }
            if (!this.menunggu) return;
            const urutan = this.urutan;
            const items = Object.fromEntries(this.items.map((i) => [i.id, i.qty]));
            this.jalan = fetch(this.url, {
                method: 'PUT',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf(), 'X-Requested-With': 'XMLHttpRequest' },
                body: JSON.stringify({ items }),
            })
                .then(async (res) => {
                    if (!res.ok) throw new Error(res.status === 419 ? 'sesi' : 'server');
                    const data = await res.json();
                    this.gagal = false;
                    // ada klik baru selama request berjalan: keadaan di browser lebih baru, jangan ditimpa
                    if (urutan === this.urutan) {
                        this.items = data.items;
                        if (data.pesan?.length) this.pesan = data.pesan.join(' ');
                    }
                    this.tersimpan = urutan;
                    window.Livewire?.dispatch('keranjang-tersimpan');
                })
                .catch((e) => {
                    this.gagal = true;
                    this.pesan = e.message === 'sesi'
                        ? 'Sesi sudah habis. Muat ulang halaman supaya keranjang tersimpan.'
                        : 'Keranjang belum tersimpan karena koneksi terputus. Kami coba lagi saat kamu checkout.';
                })
                .finally(() => {
                    this.jalan = null;
                });
            await this.jalan;
            // klik yang datang selama request berjalan dikirim sebagai request berikutnya
            if (this.menunggu && !this.gagal) {
                clearTimeout(this.timer);
                this.timer = setTimeout(() => this.simpan(), JEDA);
            }
        },

        /** Pastikan perubahan terakhir sudah sampai server (dipakai sebelum pindah ke checkout). */
        async selesaikan() {
            if (this.menunggu || this.jalan) await this.simpan();
            return !this.menunggu;
        },

        /** Link ke checkout: kalau ada perubahan yang belum terkirim, kirim dulu baru pindah halaman. */
        async pergi(event, url) {
            if (!this.menunggu && !this.jalan) return;
            event.preventDefault();
            await this.selesaikan();
            window.location.href = url;
        },

        /** Halaman dipulihkan dari cache "kembali" browser: ambil keadaan terbaru dari server. */
        async muatUlang() {
            const res = await fetch(this.url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' }).catch(() => null);
            if (!res?.ok || this.menunggu) return;
            const data = await res.json();
            this.items = data.items;
        },

        /** Halaman ditinggal sebelum perubahan terkirim (link lain, tutup tab): kirim lewat sendBeacon. */
        kirimTerakhir() {
            if (!this.menunggu || !navigator.sendBeacon) return;
            const form = new FormData();
            form.append('_token', csrf());
            form.append('_method', 'PUT');
            if (this.items.length === 0) form.append('kosong', '1');
            this.items.forEach((i) => form.append(`items[${i.id}]`, String(i.qty)));
            navigator.sendBeacon(this.url, form);
        },
    });

    window.addEventListener('pagehide', () => Alpine.store('keranjang').kirimTerakhir());
    window.addEventListener('pageshow', (e) => {
        if (e.persisted) Alpine.store('keranjang').muatUlang();
    });
    // app Android Teh Erma: tiap layar app punya halaman sendiri, dan layar ini tampil lagi sesudah layar di atasnya
    // (keranjang, produk lain) ditutup. Keranjang bisa sudah berubah di sana: ambil keadaan terbaru dari server
    window.addEventListener('teherma:tampil', () => Alpine.store('keranjang').muatUlang());
}
