<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use Illuminate\Database\Seeder;

/**
 * Halaman info dan legal plus FAQ awal. Dasar hukumnya diverifikasi dari naskah resmi (riset I, 16 Okt 2026):
 * PP 80/2019 Pasal 13, 27, 53, 58, 59, 69, 71; UU 8/1999 Pasal 4, 7, 18, 19; UU 27/2022 Pasal 5 sampai 13, 20,
 * 21, 30, 32, 43, 44, 46. Token {nama_toko}, {alamat}, {whatsapp}, {email} diganti nilai Pengaturan Toko saat
 * tampil, jadi halaman ikut berubah kalau kontak diubah. firstOrCreate: suntingan pemilik tidak ditimpa.
 */
class ContentSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->pages() as $i => $page) {
            Page::query()->firstOrCreate(['slug' => $page['slug']], [...$page, 'sort_order' => $i + 1, 'is_published' => true]);
        }

        foreach ($this->faqs() as $i => [$question, $answer, $group]) {
            Faq::query()->firstOrCreate(['question' => $question], [
                'answer' => $answer,
                'group' => $group,
                'sort_order' => $i + 1,
                'is_published' => true,
            ]);
        }
    }

    /** @return list<array{slug:string, title:string, excerpt:string, meta_description:string, footer_group:string, body:string}> */
    private function pages(): array
    {
        return [
            [
                'slug' => 'tentang-kami',
                'title' => 'Tentang Teh Erma Snack',
                'footer_group' => 'info',
                'excerpt' => 'Camilan gurih dari Cilacap, dikemas rapi dan dikirim ke seluruh Indonesia.',
                'meta_description' => 'Teh Erma Snack: keripik, kerupuk, dan aneka snack dari Cilacap. Pesan online, bayar lewat Midtrans, dikirim ke seluruh Indonesia.',
                'body' => <<<'HTML'
<p>{nama_toko} adalah usaha camilan dari Cilacap, Jawa Tengah. Kami menyiapkan keripik, kerupuk, dan aneka snack gurih dalam kemasan siap makan untuk teman ngeteh, bekal, oleh-oleh, dan stok jualan.</p>
<h2>Yang kami jual</h2>
<p>Semua produk yang tampil di toko ini bisa dipesan langsung: pilih produk, masukkan ke keranjang, isi alamat, lalu bayar lewat Midtrans. Harga, foto, dan keterangan tiap produk ada di halaman produknya masing-masing.</p>
<h2>Dikirim ke seluruh Indonesia</h2>
<p>Pesanan dikirim dari Cilacap lewat kurir pilihanmu. Ongkos kirim dihitung otomatis saat checkout dari berat paket dan alamat tujuan. Kalau kamu di Cilacap, kamu juga bisa memilih ambil sendiri.</p>
<h2>Terbuka untuk reseller</h2>
<p>Kami menerima reseller dari kota mana pun. Daftar lewat halaman <a href="/reseller">Reseller</a>, nanti admin menghubungi lewat WhatsApp.</p>
<h2>Alamat dan kontak</h2>
<p>{nama_toko}<br>{alamat}<br>WhatsApp: {whatsapp}<br>Email: {email}</p>
HTML,
            ],
            [
                'slug' => 'cara-pesan',
                'title' => 'Cara Pesan',
                'footer_group' => 'info',
                'excerpt' => 'Pesan dalam lima langkah, tanpa perlu bikin akun.',
                'meta_description' => 'Cara pesan camilan Teh Erma Snack secara online: pilih produk, checkout tanpa akun, bayar lewat Midtrans, pantau status pesanan.',
                'body' => <<<'HTML'
<ol>
<li><strong>Pilih produk.</strong> Buka halaman <a href="/produk">Produk</a>, tentukan jumlahnya, lalu tekan <em>Tambah ke keranjang</em>.</li>
<li><strong>Checkout tanpa akun.</strong> Buka keranjang, tekan <em>Checkout</em>, lalu isi nama, nomor WhatsApp, dan alamat lengkap. Email boleh dikosongkan.</li>
<li><strong>Pilih pengiriman.</strong> Cari kelurahan atau kecamatan tujuan, lalu pilih kurir dan layanannya. Ongkos kirim langsung tampil. Pembeli di Cilacap bisa memilih ambil sendiri.</li>
<li><strong>Bayar lewat Midtrans.</strong> Tekan <em>Bayar sekarang</em>, lalu pilih metode yang tersedia di halaman pembayaran Midtrans (contohnya QRIS, transfer virtual account bank, atau e-wallet). Batas waktu bayar tertulis di halaman pesanan.</li>
<li><strong>Pantau pesanan.</strong> Simpan link halaman pesanan yang muncul sesudah checkout. Status pembayaran, pengemasan, pengiriman, dan nomor resi tampil di sana. Link yang sama juga bisa dibuka lagi dari halaman <a href="/cek-pesanan">Cek pesanan</a> dengan nomor pesanan dan nomor WhatsApp.</li>
</ol>
<p>Lebih nyaman lewat chat? Pesan langsung ke WhatsApp {whatsapp}. Admin mencatat pesananmu di sistem yang sama, jadi stok dan statusnya tetap tercatat.</p>
HTML,
            ],
            [
                'slug' => 'pengiriman',
                'title' => 'Kebijakan Pengiriman',
                'footer_group' => 'legal',
                'excerpt' => 'Dikirim dari Cilacap lewat kurir pilihan, ongkir dihitung otomatis saat checkout.',
                'meta_description' => 'Kebijakan pengiriman Teh Erma Snack: asal kirim Cilacap, pilihan kurir, cara menghitung ongkir, waktu proses, dan ambil sendiri.',
                'body' => <<<'HTML'
<h2>Asal pengiriman</h2>
<p>Semua pesanan dikirim dari {alamat}.</p>
<h2>Kurir dan ongkos kirim</h2>
<p>Pilihan kurir dan layanan (contohnya JNE, J&amp;T, SiCepat, POS Indonesia, AnterAja, dan TIKI) tampil saat checkout sesuai alamat tujuan. Ongkos kirim dihitung otomatis dari berat paket dan alamat tujuan, lalu ditambahkan ke total belanja sebelum kamu membayar. Jumlah yang kamu bayar sama dengan jumlah yang tertulis di halaman checkout.</p>
<p>Berat paket dihitung dari berat tiap produk ditambah berat kemasan pengiriman. Kurir bisa menghitung berat dari ukuran paket (berat volumetrik) kalau ukurannya lebih menentukan daripada beratnya.</p>
<h2>Waktu proses</h2>
<p>Pesanan yang sudah dibayar dikemas dan diserahkan ke kurir dalam {waktu_proses}. Pesanan yang dibayar pada hari Minggu atau hari libur nasional diproses pada hari kerja berikutnya. Perkiraan lama perjalanan di halaman checkout berasal dari kurir dan bukan jaminan kami.</p>
<h2>Nomor resi</h2>
<p>Begitu paket diserahkan ke kurir, nomor resi tampil di halaman status pesananmu. Kamu bisa melacak paket di situs atau aplikasi kurir yang dipilih.</p>
<h2>Ambil sendiri</h2>
<p>Pembeli yang memilih <em>Ambil sendiri</em> tidak dikenai ongkos kirim. Ambil pesanan di alamat di atas sesudah pembayaran lunas. Hubungi WhatsApp {whatsapp} dulu untuk memastikan pesanan sudah siap.</p>
<h2>Paket bermasalah</h2>
<p>Kalau paket datang rusak, isinya salah atau kurang, atau terlambat dari perkiraan pengiriman, hubungi kami paling lambat {batas_retur} sesudah paket diterima. Foto atau video saat membuka paket mempercepat proses pengecekan. Ketentuan lengkapnya ada di <a href="/kebijakan-pengembalian">Kebijakan Pengembalian Barang dan Dana</a>.</p>
<p>Pastikan alamat dan nomor penerima yang kamu isi sudah benar. Paket yang kembali karena alamat atau nomor penerima keliru dapat dikirim ulang dengan ongkos kirim ulang ditanggung pembeli.</p>
HTML,
            ],
            [
                'slug' => 'kebijakan-pengembalian',
                'title' => 'Kebijakan Pengembalian Barang dan Dana',
                'footer_group' => 'legal',
                'excerpt' => 'Barang salah, rusak, cacat, kedaluwarsa, atau terlambat? Tukar barang atau dana kembali.',
                'meta_description' => 'Kebijakan pengembalian barang dan dana Teh Erma Snack: syarat, batas waktu, cara mengajukan, ongkos kirim balik, dan cara dana dikembalikan.',
                'body' => <<<'HTML'
<p>Kebijakan ini mengikuti Peraturan Pemerintah Nomor 80 Tahun 2019 tentang Perdagangan Melalui Sistem Elektronik dan Undang-Undang Nomor 8 Tahun 1999 tentang Perlindungan Konsumen.</p>
<h2>Kapan kamu bisa menukar barang atau membatalkan pembelian</h2>
<p>Kamu bisa meminta penukaran barang atau pembatalan pembelian paling lambat <strong>{batas_retur} sejak barang diterima</strong> kalau:</p>
<ol>
<li>barang yang dikirim salah atau tidak sesuai dengan pesanan;</li>
<li>waktu pengiriman tidak sesuai dengan yang dijanjikan;</li>
<li>ada cacat tersembunyi;</li>
<li>barang rusak; atau</li>
<li>barang kedaluwarsa.</li>
</ol>
<p>Untuk keadaan lain, hubungi kami juga. Kami akan membantu mencari jalan keluar yang adil.</p>
<h2>Cara mengajukan</h2>
<ol>
<li>Hubungi WhatsApp {whatsapp} atau email {email}.</li>
<li>Sebutkan nomor pesanan (contoh TES-261016-0001), keadaan barang, dan pilihanmu: tukar barang atau dana kembali.</li>
<li>Lampirkan foto barang dan kemasannya. Video saat membuka paket sangat membantu kalau ada.</li>
</ol>
<p>Kami membalas paling lambat 1 x 24 jam pada hari kerja dan memberi keputusan paling lambat 3 hari kerja sesudah data pengajuan lengkap.</p>
<h2>Ongkos kirim balik</h2>
<p>Kalau barang perlu dikirim balik, ongkos kirimnya kami tanggung. Ongkos kirim dibebankan ke pembeli hanya kalau kesalahan terjadi karena ketidaktelitian pembeli, misalnya salah memilih produk atau salah menulis alamat.</p>
<h2>Pembatalan sebelum dan sesudah bayar</h2>
<ul>
<li><strong>Belum dibayar:</strong> pesanan batal sendiri kalau batas waktu bayar habis. Tidak ada biaya apa pun.</li>
<li><strong>Sudah dibayar, belum dikirim:</strong> hubungi kami untuk membatalkan. Seluruh pembayaran, termasuk ongkos kirim, kami kembalikan.</li>
<li><strong>Sudah dikirim:</strong> berlaku ketentuan penukaran dan pembatalan di atas.</li>
</ul>
<h2>Cara dana dikembalikan</h2>
<p>Pengembalian dana kami proses paling lambat 7 hari sejak pengajuan disetujui:</p>
<ul>
<li><strong>Kartu kredit, GoPay, QRIS, ShopeePay, dan Akulaku:</strong> dikembalikan lewat Midtrans ke metode pembayaran yang kamu pakai. Lama dana sampai mengikuti penerbitnya; menurut Midtrans contohnya kartu kredit 7 sampai 14 hari kerja, GoPay sampai 1 x 24 jam, ShopeePay sampai 20 hari.</li>
<li><strong>Transfer virtual account bank serta Indomaret atau Alfamart:</strong> metode ini tidak punya fitur refund di Midtrans, jadi kami transfer langsung ke rekening bank yang kamu berikan.</li>
</ul>
<p>Kalau sebagian pesanan saja yang bermasalah, dana yang dikembalikan sebesar harga barang yang bermasalah ditambah ongkos kirim yang terkait.</p>
HTML,
            ],
            [
                'slug' => 'syarat-dan-ketentuan',
                'title' => 'Syarat dan Ketentuan',
                'footer_group' => 'legal',
                'excerpt' => 'Aturan belanja di toko online Teh Erma Snack.',
                'meta_description' => 'Syarat dan ketentuan belanja di Teh Erma Snack: identitas penjual, harga, pembayaran lewat Midtrans, pengiriman, pengembalian, pengaduan, dan penyelesaian sengketa.',
                'body' => <<<'HTML'
<p>Dengan memesan di situs ini, kamu menyetujui syarat dan ketentuan berikut. Bacalah bersama <a href="/kebijakan-pengembalian">Kebijakan Pengembalian Barang dan Dana</a>, <a href="/pengiriman">Kebijakan Pengiriman</a>, dan <a href="/kebijakan-privasi">Kebijakan Privasi</a>.</p>
<h2>1. Penjual</h2>
<p>Situs ini dikelola oleh {nama_toko}, {alamat}. WhatsApp {whatsapp}, email {email}.</p>
<h2>2. Produk dan harga</h2>
<ul>
<li>Foto, nama, harga, dan keterangan tiap produk tertulis di halaman produknya. Kami berusaha memastikan foto sesuai dengan barang yang dikirim.</li>
<li>Semua harga dalam rupiah. Harga yang berlaku adalah harga yang tampil saat kamu membuat pesanan. Perubahan harga sesudahnya tidak mengubah pesanan yang sudah dibuat.</li>
<li>Stok terbatas. Kalau barang ternyata habis sesudah kamu membayar, kami menghubungimu untuk memilih produk pengganti atau dana kembali penuh.</li>
</ul>
<h2>3. Pesanan dan pembayaran</h2>
<ul>
<li>Pesanan dibuat tanpa akun dengan mengisi nama, nomor WhatsApp, dan alamat. Pastikan datanya benar.</li>
<li>Pembayaran diproses oleh Midtrans. Metode yang tersedia tampil di halaman pembayaran. Data kartu atau rekening kamu dimasukkan langsung di halaman Midtrans dan tidak tersimpan di sistem kami.</li>
<li>Setiap pesanan punya batas waktu bayar yang tertulis di halaman pesanan. Pesanan yang belum dibayar sampai batas itu batal otomatis.</li>
<li>Pesanan dianggap lunas sesudah Midtrans mengonfirmasi pembayarannya. Status terbaru selalu tampil di halaman status pesananmu.</li>
</ul>
<h2>4. Pengiriman</h2>
<p>Ongkos kirim dihitung saat checkout dan dibayar bersama pesanan. Waktu proses dan ketentuan pengiriman lainnya ada di <a href="/pengiriman">Kebijakan Pengiriman</a>.</p>
<h2>5. Penukaran, pembatalan, dan pengembalian dana</h2>
<p>Kamu bisa meminta penukaran barang atau pembatalan pembelian paling lambat {batas_retur} sejak barang diterima kalau barang salah atau tidak sesuai, waktu pengiriman tidak sesuai, ada cacat tersembunyi, rusak, atau kedaluwarsa. Ongkos kirim balik kami tanggung kecuali kesalahan terjadi karena ketidaktelitian pembeli. Rinciannya di <a href="/kebijakan-pengembalian">Kebijakan Pengembalian Barang dan Dana</a>.</p>
<h2>6. Layanan pengaduan</h2>
<ul>
<li><strong>Alamat dan kontak:</strong> {alamat}; WhatsApp {whatsapp}; email {email}.</li>
<li><strong>Prosedur:</strong> kirim nomor pesanan, uraian masalah, dan foto pendukung lewat WhatsApp atau email.</li>
<li><strong>Tindak lanjut:</strong> pengaduan dicatat, dicek terhadap data pesanan, lalu diselesaikan dengan penukaran barang, pengembalian dana, atau penjelasan tertulis.</li>
<li><strong>Petugas:</strong> pengaduan ditangani langsung oleh pemilik usaha atau admin {nama_toko}.</li>
<li><strong>Jangka waktu:</strong> kami membalas paling lambat 1 x 24 jam pada hari kerja dan menyelesaikan pengaduan paling lambat 7 hari sejak data pengaduan lengkap kami terima.</li>
</ul>
<h2>7. Data pribadi</h2>
<p>Kami memakai data yang kamu berikan hanya untuk memproses pesanan, sesuai <a href="/kebijakan-privasi">Kebijakan Privasi</a>.</p>
<h2>8. Penyelesaian sengketa</h2>
<p>Syarat dan ketentuan ini tunduk pada hukum Republik Indonesia. Perselisihan diselesaikan lebih dulu secara musyawarah. Kalau tidak tercapai kesepakatan, kamu dapat menempuh penyelesaian lewat Badan Penyelesaian Sengketa Konsumen atau pengadilan sesuai peraturan perundang-undangan.</p>
<h2>9. Perubahan</h2>
<p>Kami dapat memperbarui syarat dan ketentuan ini. Versi terbaru selalu ada di halaman ini, dan perubahan tidak berlaku surut untuk pesanan yang sudah dibuat.</p>
HTML,
            ],
            [
                'slug' => 'kebijakan-privasi',
                'title' => 'Kebijakan Privasi',
                'footer_group' => 'legal',
                'excerpt' => 'Data apa yang kami kumpulkan, untuk apa, dan hak kamu atas datamu.',
                'meta_description' => 'Kebijakan privasi Teh Erma Snack: data yang dikumpulkan saat pesan, tujuan pemakaian, pihak penerima, lama penyimpanan, keamanan, dan hak kamu sesuai UU Pelindungan Data Pribadi.',
                'body' => <<<'HTML'
<p>Kebijakan ini menjelaskan cara {nama_toko} memproses data pribadi pembeli, mengikuti Undang-Undang Nomor 27 Tahun 2022 tentang Pelindungan Data Pribadi dan Peraturan Pemerintah Nomor 80 Tahun 2019.</p>
<h2>Siapa yang memproses datamu</h2>
<p>{nama_toko}, {alamat}. Pertanyaan dan permintaan tentang data pribadi: WhatsApp {whatsapp} atau email {email}.</p>
<h2>Data yang kami kumpulkan</h2>
<ul>
<li><strong>Saat checkout:</strong> nama, nomor WhatsApp, email (kalau diisi), nama dan nomor penerima, alamat pengiriman, catatan pesanan, serta produk dan jumlah yang dipesan.</li>
<li><strong>Saat membayar:</strong> status pembayaran, metode, waktu, dan nomor referensi dari Midtrans. Nomor kartu, PIN, dan kata sandi bank tidak pernah kami terima atau simpan; semuanya dimasukkan langsung di halaman Midtrans.</li>
<li><strong>Saat mendaftar reseller:</strong> nama, nomor WhatsApp, email, kota, jenis usaha, dan pesan yang kamu tulis.</li>
<li><strong>Data teknis:</strong> alamat IP dan cookie sesi yang dibutuhkan supaya keranjang dan formulir bekerja.</li>
<li><strong>Statistik kunjungan:</strong> kami memakai Google Analytics untuk menghitung kunjungan dan pembelian secara keseluruhan: halaman yang dibuka, produk yang dilihat atau dibeli beserta nomor pesanannya, jenis perangkat dan browser, perkiraan lokasi sampai tingkat kota, dan dari mana kunjungan datang. Google Analytics memasang cookie <code>_ga</code> di browsermu. Nama, nomor WhatsApp, email, dan alamatmu tidak kami kirim ke Google. Kami tidak memasang iklan.</li>
</ul>
<h2>Untuk apa data dipakai</h2>
<ul>
<li>memproses, mengemas, dan mengirim pesanan;</li>
<li>menghubungimu soal pesanan, pembayaran, pengiriman, dan pengaduan;</li>
<li>menghitung statistik kunjungan dan penjualan supaya toko ini bisa diperbaiki;</li>
<li>memenuhi kewajiban hukum, termasuk pencatatan transaksi dan pajak.</li>
</ul>
<p>Dasar pemrosesannya adalah pelaksanaan perjanjian jual beli yang kamu buat saat memesan dan pemenuhan kewajiban hukum. Kalau kelak kami ingin mengirim promosi, kami akan meminta persetujuanmu lebih dulu dan kamu bisa menariknya kapan saja. Statistik kunjungan diproses berdasarkan kepentingan yang sah untuk memperbaiki toko ini, dan kamu bisa menolaknya kapan saja.</p>
<h2>Menolak statistik kunjungan</h2>
<p>Blokir atau hapus cookie situs ini di pengaturan browser, atau pasang <a href="https://tools.google.com/dlpage/gaoptout" rel="noopener">Google Analytics Opt-out Browser Add-on</a>. Belanja tetap bisa dilakukan seperti biasa.</p>
<h2>Pihak yang menerima data</h2>
<ul>
<li><strong>Midtrans</strong>, untuk memproses pembayaran;</li>
<li><strong>perusahaan kurir</strong> yang kamu pilih, sebatas nama, nomor, dan alamat penerima;</li>
<li><strong>Google</strong>, penyedia Google Analytics, sebatas statistik kunjungan di atas;</li>
<li><strong>penyedia server</strong> tempat situs ini berjalan.</li>
</ul>
<p>Kami tidak menjual atau menyewakan datamu kepada siapa pun.</p>
<h2>Berapa lama data disimpan</h2>
<p>Data pesanan dan pembayaran disimpan selama dibutuhkan untuk pesanan dan kewajiban pencatatan transaksi menurut peraturan. Data pendaftaran reseller yang tidak berlanjut dihapus sesudah tidak diperlukan lagi.</p>
<h2>Keamanan</h2>
<p>Situs ini memakai koneksi terenkripsi (HTTPS), panel admin hanya bisa dibuka petugas yang punya akun, dan data pembayaran diproses oleh Midtrans. Kalau terjadi kegagalan pelindungan data pribadi, kami memberi tahu kamu secara tertulis paling lambat 3 x 24 jam.</p>
<h2>Hak kamu</h2>
<p>Sesuai UU Pelindungan Data Pribadi, kamu berhak:</p>
<ul>
<li>mendapat informasi tentang identitas kami, dasar hukum, dan tujuan pemakaian datamu;</li>
<li>mengakses dan mendapat salinan datamu;</li>
<li>melengkapi, memperbarui, dan memperbaiki datamu;</li>
<li>meminta pemrosesan dihentikan serta datamu dihapus atau dimusnahkan;</li>
<li>menarik kembali persetujuan yang pernah kamu berikan;</li>
<li>menunda atau membatasi pemrosesan;</li>
<li>mendapat datamu dalam format yang lazim dipakai; dan</li>
<li>menggugat dan menerima ganti rugi atas pelanggaran pemrosesan datamu.</li>
</ul>
<p>Ajukan permintaan lewat WhatsApp atau email di atas. Permintaan akses dan perbaikan data kami jawab paling lambat 3 x 24 jam sejak kami terima. Data yang wajib kami simpan karena peraturan, misalnya catatan transaksi, tetap disimpan sampai kewajiban itu berakhir.</p>
<h2>Perubahan kebijakan</h2>
<p>Versi terbaru kebijakan ini selalu ada di halaman ini.</p>
HTML,
            ],
        ];
    }

    /** @return list<array{0:string, 1:string, 2:string}> pertanyaan, jawaban (HTML), kelompok */
    private function faqs(): array
    {
        return [
            ['Bagaimana cara pesan?', '<p>Pilih produk, masukkan ke keranjang, lalu checkout dengan mengisi nama, nomor WhatsApp, dan alamat. Tidak perlu bikin akun. Langkah lengkapnya ada di halaman <a href="/cara-pesan">Cara Pesan</a>.</p>', 'Pemesanan'],
            ['Bisa bayar pakai apa saja?', '<p>Pembayaran diproses Midtrans. Metode yang tersedia tampil di halaman pembayaran, contohnya QRIS, transfer virtual account bank, dan e-wallet.</p>', 'Pembayaran'],
            ['Berapa lama batas waktu bayar?', '<p>Batas waktu bayar tertulis di halaman pesananmu. Kalau lewat, pesanan batal otomatis tanpa biaya, dan kamu bisa membuat pesanan baru.</p>', 'Pembayaran'],
            ['Sudah bayar tapi status belum berubah?', '<p>Status biasanya berubah otomatis dalam beberapa menit. Buka lagi halaman pesananmu. Kalau sesudah 1 jam masih menunggu, kirim nomor pesanan dan bukti bayar ke WhatsApp kami.</p>', 'Pembayaran'],
            ['Pesanan dikirim pakai apa dan berapa ongkirnya?', '<p>Pilihan kurir dan ongkos kirimnya tampil saat checkout, dihitung otomatis dari berat paket dan alamat tujuan. Rinciannya di <a href="/pengiriman">Kebijakan Pengiriman</a>.</p>', 'Pengiriman'],
            ['Bisa ambil sendiri?', '<p>Bisa. Pilih <em>Ambil sendiri</em> saat checkout, tanpa ongkos kirim. Alamat pengambilan ada di halaman <a href="/kontak">Kontak</a>.</p>', 'Pengiriman'],
            ['Bagaimana cara cek status pesanan?', '<p>Buka link halaman pesanan yang muncul sesudah checkout, atau buka <a href="/cek-pesanan">Cek pesanan</a> lalu masukkan nomor pesanan dan nomor WhatsApp yang kamu pakai saat memesan.</p>', 'Pemesanan'],
            ['Paket datang rusak atau isinya salah, bagaimana?', '<p>Hubungi kami paling lambat {batas_retur} sejak paket diterima, sertakan nomor pesanan dan fotonya. Kamu bisa memilih tukar barang atau dana kembali, dan ongkos kirim baliknya kami tanggung. Lihat <a href="/kebijakan-pengembalian">Kebijakan Pengembalian</a>.</p>', 'Pengiriman'],
            ['Bisa jadi reseller?', '<p>Bisa, dari kota mana pun. Isi formulir di halaman <a href="/reseller">Reseller</a>, nanti admin menghubungi lewat WhatsApp untuk mengirim daftar harga dan syaratnya.</p>', 'Reseller'],
        ];
    }
}
