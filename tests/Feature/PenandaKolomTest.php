<?php

namespace Tests\Feature;

use App\Livewire\Kasir\KasirPage;
use App\Livewire\Shop\CheckoutPage;
use App\Models\Order;
use App\Models\ResellerApplication;
use App\Models\User;
use App\Support\Cart;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\Support\PemeriksaPenanda;
use Tests\TestCase;

/**
 * Gate penanda kolom (heuristic STANDAR U), dibuat 16 Okt 2026 sesudah pemilik menemukan form yang kolom wajibnya
 * tidak bertanda. Tiga lapis: (1) tiap kolom terlihat di SEMUA form toko dan kasir punya bintang, "(opsional)", atau
 * alasan tertulis; (2) kolom bertanda bintang SAMA dengan kolom yang ditolak saat form dikirim kosong, di tiap state
 * form bersyarat; (3) kolom "(opsional)" benar-benar lolos di server. Plus pindai statis panel Filament untuk wajib
 * yang tidak bertanda (requiredWithout dan sejenisnya).
 */
class PenandaKolomTest extends TestCase
{
    use RefreshDatabase;

    private const TUJUAN = 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213';

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        // layar kasir web mati bawaan sejak 22 Okt 2026 (kasir lewat app); penandanya tetap diuji selama code-nya ada
        Settings::set('kasir.web_enabled', true);
        User::factory()->owner()->create();
        Http::fake([
            'rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3 day'],
            ]]),
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-uji', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/uji'], 201),
        ]);
    }

    private function isiKeranjang(): int
    {
        $product = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu', 'price' => 10000]);
        Cart::set($product->id, 2);

        return $product->id;
    }

    /** @return list<string> */
    private function kunciError(\Illuminate\Support\MessageBag $bag): array
    {
        $kunci = array_values(array_unique($bag->keys()));
        sort($kunci);

        return $kunci;
    }

    public function test_pemeriksa_menangkap_tiap_jenis_pelanggaran(): void
    {
        $bagus = '<form><label for="a" class="label">Nama<span class="tanda-wajib" aria-hidden="true">*</span></label><input id="a" wire:model="name" aria-required="true">'
            .'<label for="b">Email <span>(opsional)</span></label><input id="b" name="email">'
            .'<div aria-hidden="true"><input name="website"></div><div style="display: none"><input id="c" name="tersembunyi"></div>'
            .'<input type="hidden" name="_token"><select data-penanda="bawaan"><option value="1" selected>Gudang</option></select></form>';
        $this->assertSame([], PemeriksaPenanda::masalah(PemeriksaPenanda::kolom($bagus)));
        $this->assertSame(['name'], PemeriksaPenanda::wajib(PemeriksaPenanda::kolom($bagus)));

        $kasus = [
            'tanpa penanda' => '<form><label for="a">Nama</label><input id="a" name="name"></form>',
            'bintang tanpa aria-required' => '<form><label for="a">Nama<span class="tanda-wajib">*</span></label><input id="a" name="name"></form>',
            'opsional tetapi aria-required' => '<form><label for="a">Email (opsional)</label><input id="a" name="email" required></form>',
            'alasan tidak dikenal' => '<form><input name="x" data-penanda="lupa"></form>',
            'alasan sekaligus bertanda' => '<form><label for="a">Kota<span class="tanda-wajib">*</span></label><input id="a" name="city" data-penanda="bawaan" required></form>',
            'radio grup tanpa penanda' => '<form><fieldset><legend>Kurir</legend><div role="radiogroup" data-kolom="courierKey"><input type="radio" name="k" value="1"></div></fieldset></form>',
        ];
        foreach ($kasus as $nama => $html) {
            $this->assertNotSame([], PemeriksaPenanda::masalah(PemeriksaPenanda::kolom($html)), "pemeriksa harus menangkap: {$nama}");
        }
    }

    public function test_semua_form_toko_dan_kasir_punya_penanda_yang_jujur(): void
    {
        $id = $this->isiKeranjang();
        $produk = \App\Models\Product::query()->findOrFail($id);
        $html = [];
        foreach (['/', '/produk', '/produk/'.$produk->slug, '/reseller', '/cek-pesanan', '/kasir/masuk', '/soundbox'] as $url) {
            $html[$url] = $this->get($url)->assertOk()->getContent();
        }
        $html['checkout kirim'] = Livewire::test(CheckoutPage::class)->html();
        $html['checkout tujuan dan penerima lain'] = Livewire::test(CheckoutPage::class)
            ->set('destinationId', 19032)->set('destinationLabel', self::TUJUAN)->set('differentRecipient', true)->html();
        $html['checkout ambil sendiri'] = Livewire::test(CheckoutPage::class)->set('fulfillment', 'pickup')->html();

        $this->actingAs(User::factory()->kasir()->create());
        $kasir = Livewire::test(KasirPage::class);
        $html['kasir buka'] = $kasir->html();
        $kasir->set('openingCash', 50000)->call('openShift');
        $html['kasir jual'] = $kasir->html();
        $kasir->call('checkout', 'tunai', [$id => 2]);
        $html['kasir tunai'] = $kasir->html();
        $kasir->call('backToCart')->call('startClose');
        $html['kasir tutup'] = $kasir->html();

        $total = 0;
        foreach ($html as $tempat => $isi) {
            $kolom = PemeriksaPenanda::kolom($isi);
            $total += count($kolom);
            $this->assertSame([], PemeriksaPenanda::masalah($kolom), "penanda kolom di {$tempat}");
        }
        // nol temuan atas nol kolom bukan lulus: pemeriksa benar-benar membaca kolom
        $this->assertGreaterThanOrEqual(45, $total);
    }

    public function test_bintang_sama_dengan_kolom_yang_ditolak_saat_dikirim_kosong(): void
    {
        $this->isiKeranjang();
        $states = [
            'kirim tanpa tujuan' => fn () => Livewire::test(CheckoutPage::class),
            'kirim dengan tujuan dan penerima lain' => fn () => Livewire::test(CheckoutPage::class)
                ->set('destinationId', 19032)->set('destinationLabel', self::TUJUAN)->set('differentRecipient', true),
            'ambil sendiri' => fn () => Livewire::test(CheckoutPage::class)->set('fulfillment', 'pickup'),
        ];
        foreach ($states as $nama => $buat) {
            $bintang = PemeriksaPenanda::wajib(PemeriksaPenanda::kolom($buat()->html()));
            $ditolak = $this->kunciError($buat()->call('placeOrder')->errors());
            $this->assertSame($ditolak, $bintang, "checkout {$nama}: bintang harus sama dengan kolom yang ditolak");
            $this->assertNotSame([], $bintang);
        }

        foreach (['/reseller' => '/reseller', '/cek-pesanan' => '/cek-pesanan', '/kasir/masuk' => '/kasir/masuk'] as $halaman => $kirim) {
            $bintang = PemeriksaPenanda::wajib(PemeriksaPenanda::kolom($this->get($halaman)->getContent()));
            $this->post($kirim, [])->assertSessionHasErrors();
            $ditolak = $this->kunciError(session('errors')->getBag('default'));
            $this->assertSame($ditolak, $bintang, "{$halaman}: bintang harus sama dengan kolom yang ditolak");
            session()->forget('errors');
        }

        $this->actingAs(User::factory()->kasir()->create());
        $kasir = Livewire::test(KasirPage::class);
        $this->assertSame(['openingCash'], PemeriksaPenanda::wajib(PemeriksaPenanda::kolom($kasir->html())));
        $this->assertSame(['openingCash'], $this->kunciError($kasir->call('openShift')->errors()));

        $id = \App\Models\Product::query()->value('id');
        $kasir->set('openingCash', 0)->call('openShift')->call('checkout', 'tunai', [$id => 1]);
        $this->assertSame(['cashReceived'], PemeriksaPenanda::wajib(PemeriksaPenanda::kolom($kasir->html())));
        $this->assertSame(['cashReceived'], $this->kunciError($kasir->call('payCash')->errors()));

        $kasir->call('backToCart')->call('startClose');
        $this->assertSame(['countedCash'], PemeriksaPenanda::wajib(PemeriksaPenanda::kolom($kasir->html())));
        $this->assertSame(['countedCash'], $this->kunciError($kasir->call('closeShift')->errors()));
    }

    public function test_kolom_opsional_benar_benar_boleh_kosong_di_server(): void
    {
        $this->isiKeranjang();
        Livewire::test(CheckoutPage::class)
            ->set('fulfillment', 'pickup')->set('name', 'Budi')->set('phone', '0812-3456-7890')->set('agree', true)
            ->call('placeOrder')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(1, Order::query()->count());

        $this->isiKeranjang();
        Livewire::test(CheckoutPage::class)
            ->set('name', 'Siti')->set('phone', '081298765432')->set('agree', true)
            ->set('destinationId', 19032)->set('destinationLabel', self::TUJUAN)->set('addressLine', 'Jl. Melati No. 5 RT 01 RW 02')
            ->set('courierKey', 'jne|REG')
            ->call('placeOrder')->assertHasNoErrors()->assertRedirect();
        $this->assertSame(2, Order::query()->count());

        $this->post('/reseller', ['name' => 'Rina', 'phone' => '0812-1111-2222', 'city' => 'Cilacap', 'consent' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect('/reseller');
        $this->assertSame(1, ResellerApplication::query()->count());

        $this->actingAs(User::factory()->kasir()->create());
        Livewire::test(KasirPage::class)->set('openingCash', 0)->call('openShift')->call('startClose')
            ->set('countedCash', 0)->call('closeShift')->assertHasNoErrors();
    }

    public function test_panel_tidak_punya_kolom_wajib_tanpa_tanda(): void
    {
        // aturan wajib bersyarat bawaan Laravel tidak memberi bintang di Filament; pakai ->required(fn ...) yang dihitung
        // dari state supaya bintangnya ikut berganti (contoh: harga reseller "salah satu", PriceTierForm)
        $pola = '/->(requiredWith|requiredWithout|requiredWithAll|requiredWithoutAll|requiredIf|requiredUnless)\(|markAsRequired\(\s*false|->rules\(\[[^\]]*[\'"]required[\'"|]/';
        $this->assertSame(1, preg_match($pola, "->requiredWithout('discount_percent')"), 'kontrol: pola harus menangkap requiredWithout');

        $temuan = [];
        foreach (File::allFiles(app_path('Filament')) as $file) {
            if (preg_match_all($pola, $file->getContents(), $m)) {
                $temuan[] = $file->getRelativePathname().': '.implode(', ', $m[0]);
            }
        }
        $this->assertSame([], $temuan);
    }
}
