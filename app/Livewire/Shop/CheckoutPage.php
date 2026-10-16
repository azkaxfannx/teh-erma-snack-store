<?php

namespace App\Livewire\Shop;

use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Livewire\Concerns\PenandaKolom;
use App\Services\CheckoutService;
use App\Services\Pricing\PriceQuote;
use App\Services\Shipping\ShippingOption;
use App\Services\Shipping\ShippingService;
use App\Support\Analytics;
use App\Support\Cart;
use App\Support\Penanda;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * Checkout tamu satu halaman: data pembeli, alamat (cari kelurahan atau kecamatan RajaOngkir), pilih kurir,
 * ringkasan, lalu buat pesanan dan buka pembayaran Midtrans. Pencarian tujuan sengaja lewat tombol Cari (bukan
 * ketik langsung) karena kuota RajaOngkir Starter cuma 100 hit per hari.
 *
 * Interaksi yang cukup diurus browser TIDAK bolak-balik ke server (heuristic STANDAR BF): ketikan dikirim bersama
 * aksi berikutnya (wire:model tanpa .live/.blur), pilih cara terima, pilih kurir, dan "penerimanya orang lain" diubah
 * Alpine lewat entangle yang ditunda, dan ringkasan ongkir plus total dihitung di browser dari angka yang sudah dikirim
 * server. Server hanya dipanggil untuk data yang browser tidak punya: cari tujuan, ongkir per kurir, buat pesanan.
 */
#[Layout('components.layouts.shop')]
#[Title('Checkout')]
class CheckoutPage extends Component
{
    use PenandaKolom;

    /** Label dan id elemen tiap kolom yang divalidasi: dipakai label di layar DAN ringkasan error di dekat tombol. */
    public const KOLOM = [
        'name' => ['Nama', 'co-nama'],
        'phone' => ['Nomor WhatsApp', 'co-hp'],
        'email' => ['Email', 'co-email'],
        'destinationId' => ['Kelurahan atau kecamatan tujuan', 'co-tujuan'],
        'addressLine' => ['Alamat lengkap', 'co-alamat'],
        'recipientName' => ['Nama penerima', 'co-penerima'],
        'recipientPhone' => ['Nomor penerima', 'co-hp-penerima'],
        'courierKey' => ['Kurir', 'co-kurir'],
        'notes' => ['Catatan', 'co-catatan'],
        'agree' => ['Persetujuan syarat dan kebijakan', 'co-setuju'],
    ];

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public string $fulfillment = 'delivery';

    public bool $differentRecipient = false;

    public string $recipientName = '';

    public string $recipientPhone = '';

    public string $addressLine = '';

    public string $destinationQuery = '';

    /** @var list<array<string, mixed>> */
    public array $destinations = [];

    public bool $searched = false;

    public ?int $destinationId = null;

    public string $destinationLabel = '';

    public string $province = '';

    public string $city = '';

    public string $district = '';

    public string $subdistrict = '';

    public string $postalCode = '';

    public string $courierKey = '';

    public string $notes = '';

    public bool $agree = false;

    public ?string $errorMessage = null;

    public function mount(): mixed
    {
        if (Cart::count() === 0) {
            return redirect()->route('cart.show');
        }

        // GA4 begin_checkout (isi keranjang saja, tanpa data pembeli)
        $this->dispatch('ga-event', name: 'begin_checkout', data: Analytics::cart(Cart::quote()));

        return null;
    }

    #[Computed]
    public function quoteWithoutShipping(): PriceQuote
    {
        return Cart::quote();
    }

    /**
     * Pilihan kurir untuk tujuan yang sudah dipilih. Tidak bergantung pada cara terima: daftar tetap dirender (disembunyikan
     * Alpine saat "Ambil sendiri"), jadi pindah cara terima bolak-balik tidak memanggil server.
     *
     * @return array{options: list<ShippingOption>, error: ?string}
     */
    #[Computed]
    public function rates(): array
    {
        if (! $this->destinationId) {
            return ['options' => [], 'error' => null];
        }

        return app(ShippingService::class)->rates($this->destinationId, $this->quoteWithoutShipping->weightGram);
    }

    #[Computed]
    public function selectedOption(): ?ShippingOption
    {
        foreach ($this->rates['options'] as $option) {
            if ($option->key() === $this->courierKey) {
                return $option;
            }
        }

        return null;
    }

    #[Computed]
    public function quote(): PriceQuote
    {
        return Cart::quote($this->fulfillment === 'delivery' ? ($this->selectedOption?->cost ?? 0) : 0);
    }

    /**
     * Angka yang dipakai Alpine untuk menghitung ongkir dan total di browser saat kurir atau cara terima diganti.
     *
     * @return array{subtotal: int, potongan: int, berat: string, kurir: array<string, array{biaya: int, label: string}>}
     */
    public function ringkasan(): array
    {
        $quote = $this->quoteWithoutShipping;
        $kurir = [];
        foreach ($this->rates['options'] as $option) {
            $kurir[$option->key()] = ['biaya' => (int) $option->cost, 'label' => $option->label()];
        }

        return [
            'subtotal' => (int) $quote->subtotal,
            'potongan' => (int) $quote->discount,
            'berat' => number_format($quote->weightGram / 1000, 1, ',', '.'),
            'kurir' => $kurir,
        ];
    }

    public function searchDestination(): void
    {
        $this->validateOnly('destinationQuery', ['destinationQuery' => ['required', 'string', 'min:3', 'max:60']], [
            'destinationQuery.required' => 'Ketik nama kelurahan, kecamatan, atau kode pos tujuan.',
            'destinationQuery.min' => 'Ketik minimal 3 huruf.',
        ]);

        $this->destinations = app(ShippingService::class)->searchDestinations($this->destinationQuery);
        $this->searched = true;
    }

    public function chooseDestination(int $id): void
    {
        $found = collect($this->destinations)->firstWhere('id', $id);
        if (! $found) {
            return;
        }

        $this->destinationId = (int) $found['id'];
        $this->destinationLabel = (string) $found['label'];
        $this->province = (string) $found['province'];
        $this->city = (string) $found['city'];
        $this->district = (string) $found['district'];
        $this->subdistrict = (string) $found['subdistrict'];
        $this->postalCode = (string) $found['zip'];
        $this->courierKey = '';
        $this->destinations = [];
        $this->searched = false;
        $this->resetValidation(['destinationId', 'destinationQuery', 'courierKey']);
        unset($this->rates, $this->selectedOption, $this->quote);
    }

    public function clearDestination(): void
    {
        $this->reset(['destinationId', 'destinationLabel', 'province', 'city', 'district', 'subdistrict', 'postalCode', 'courierKey']);
        unset($this->rates, $this->selectedOption, $this->quote);
    }

    /**
     * Kolom yang diubah sesudah percobaan kirim: error-nya dihapus (heuristic STANDAR F butir 4). Kalau masih salah,
     * error muncul lagi di klik kirim berikutnya. Nilai ketikan baru sampai di server bersama aksi berikutnya.
     */
    public function updated(string $property): void
    {
        if (array_key_exists($property, self::KOLOM)) {
            $this->resetValidation($property);
        }
        if ($property === 'fulfillment' || $property === 'courierKey') {
            unset($this->selectedOption, $this->quote);
        }
    }

    /** Isi keranjang diubah lewat laci keranjang di halaman ini: ringkasan, berat, dan ongkir dihitung ulang. */
    #[On('keranjang-tersimpan')]
    public function keranjangBerubah(): mixed
    {
        if (Cart::count() === 0) {
            return redirect()->route('cart.show');
        }
        unset($this->quoteWithoutShipping, $this->rates, $this->selectedOption, $this->quote);

        return null;
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $delivery = $this->fulfillment === 'delivery';
        $pickup = (bool) Settings::get('shipping.pickup_enabled', true);

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:25', function (string $attribute, mixed $value, \Closure $fail): void {
                if (Phone::normalize((string) $value) === null) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.');
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'fulfillment' => ['required', Rule::in($pickup ? ['delivery', 'pickup'] : ['delivery'])],
            'destinationId' => [$delivery ? 'required' : 'nullable', 'integer'],
            'addressLine' => [$delivery ? 'required' : 'nullable', 'string', 'min:10', 'max:500'],
            'recipientName' => [$delivery && $this->differentRecipient ? 'required' : 'nullable', 'string', 'max:100'],
            'recipientPhone' => [$delivery && $this->differentRecipient ? 'required' : 'nullable', 'string', 'max:25'],
            // kurir baru bisa dipilih sesudah tujuan ada, jadi baru wajib saat itu (sebelumnya yang ditagih hanya tujuannya)
            'courierKey' => [$delivery && $this->destinationId ? 'required' : 'nullable', 'string'],
            'notes' => ['nullable', 'string', 'max:500'],
            'agree' => ['accepted'],
        ];
    }

    /** @return array<string, string> */
    protected function messages(): array
    {
        return [
            'addressLine.required' => 'Tulis alamat lengkap: nama jalan, nomor rumah, RT/RW, patokan.',
            'addressLine.min' => 'Alamat terlalu pendek. Tulis nama jalan, nomor rumah, RT/RW, atau patokan.',
            'destinationId.required' => 'Cari lalu pilih kelurahan atau kecamatan tujuan.',
            'courierKey.required' => 'Pilih kurir pengiriman.',
            'agree.accepted' => 'Centang persetujuan Syarat dan Ketentuan untuk melanjutkan.',
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return Penanda::atribut(self::KOLOM);
    }

    public function placeOrder(CheckoutService $checkout): mixed
    {
        $this->errorMessage = null;
        $this->validate();

        [$courierCode, $courierService] = array_pad(explode('|', $this->courierKey, 2), 2, '');
        $delivery = $this->fulfillment === 'delivery';
        $beda = $delivery && $this->differentRecipient;

        try {
            $order = $checkout->placeWebOrder(Cart::items(), [
                'name' => trim($this->name),
                'phone' => $this->phone,
                'email' => $this->email ?: null,
                'fulfillment' => $this->fulfillment,
                'recipient_name' => $beda ? trim($this->recipientName) : trim($this->name),
                'recipient_phone' => $beda ? $this->recipientPhone : $this->phone,
                'address_line' => $delivery ? trim($this->addressLine) : null,
                'destination_id' => $this->destinationId,
                'destination_label' => $this->destinationLabel,
                'province' => $this->province ?: null,
                'city' => $this->city ?: null,
                'district' => $this->district ?: null,
                'subdistrict' => $this->subdistrict ?: null,
                'postal_code' => $this->postalCode ?: null,
                'courier_code' => $courierCode,
                'courier_service' => $courierService,
                'notes' => trim($this->notes) ?: null,
            ]);
        } catch (InsufficientStockException $e) {
            $this->errorMessage = "Stok {$e->productName} tinggal {$e->available}. Kurangi jumlahnya di keranjang lalu coba lagi.";

            return null;
        } catch (CheckoutException $e) {
            $this->errorMessage = $e->getMessage();
            unset($this->rates, $this->selectedOption, $this->quote);

            return null;
        }

        Cart::clear();

        // token Snap dibuat di sini supaya popup bisa langsung terbuka di halaman pesanan; gagal pun pesanan tetap ada
        try {
            $checkout->startSnapPayment($order);
        } catch (Throwable $e) {
            Log::warning('Snap gagal dibuat saat checkout', ['order' => $order->code, 'message' => $e->getMessage()]);
        }

        session()->flash('order_created', true);

        return redirect()->to($order->statusUrl());
    }

    public function render(): View
    {
        return view('livewire.shop.checkout-page', [
            'pickupEnabled' => (bool) Settings::get('shipping.pickup_enabled', true),
        ])->layoutData(['noindex' => true, 'livewire' => true]);
    }
}
