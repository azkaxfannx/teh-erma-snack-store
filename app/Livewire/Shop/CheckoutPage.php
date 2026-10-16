<?php

namespace App\Livewire\Shop;

use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Services\CheckoutService;
use App\Services\Pricing\PriceQuote;
use App\Services\Shipping\ShippingOption;
use App\Services\Shipping\ShippingService;
use App\Support\Analytics;
use App\Support\Cart;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Throwable;

/**
 * Checkout tamu satu halaman: data pembeli, alamat (cari kelurahan atau kecamatan RajaOngkir), pilih kurir,
 * ringkasan, lalu buat pesanan dan buka pembayaran Midtrans. Pencarian tujuan sengaja lewat tombol Cari (bukan
 * ketik langsung) karena kuota RajaOngkir Starter cuma 100 hit per hari.
 */
#[Layout('components.layouts.shop')]
#[Title('Checkout')]
class CheckoutPage extends Component
{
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

    /** @return array{options: list<ShippingOption>, error: ?string} */
    #[Computed]
    public function rates(): array
    {
        if ($this->fulfillment !== 'delivery' || ! $this->destinationId) {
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
        unset($this->rates, $this->selectedOption, $this->quote);
    }

    public function clearDestination(): void
    {
        $this->reset(['destinationId', 'destinationLabel', 'province', 'city', 'district', 'subdistrict', 'postalCode', 'courierKey']);
        unset($this->rates, $this->selectedOption, $this->quote);
    }

    public function updatedFulfillment(): void
    {
        $this->courierKey = '';
        unset($this->rates, $this->selectedOption, $this->quote);
    }

    public function updatedCourierKey(): void
    {
        unset($this->selectedOption, $this->quote);
    }

    /** @return array<string, mixed> */
    protected function rules(): array
    {
        $delivery = $this->fulfillment === 'delivery';

        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:25', function (string $attribute, mixed $value, \Closure $fail): void {
                if (Phone::normalize((string) $value) === null) {
                    $fail('Nomor WhatsApp tidak valid. Contoh: 0812-3456-7890.');
                }
            }],
            'email' => ['nullable', 'email', 'max:150'],
            'fulfillment' => ['required', 'in:delivery,pickup'],
            'recipientName' => [$delivery && $this->differentRecipient ? 'required' : 'nullable', 'string', 'max:100'],
            'recipientPhone' => [$delivery && $this->differentRecipient ? 'required' : 'nullable', 'string', 'max:25'],
            'addressLine' => [$delivery ? 'required' : 'nullable', 'string', 'min:10', 'max:500'],
            'destinationId' => [$delivery ? 'required' : 'nullable', 'integer'],
            'courierKey' => [$delivery ? 'required' : 'nullable', 'string'],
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
        return [
            'name' => 'nama',
            'phone' => 'nomor WhatsApp',
            'recipientName' => 'nama penerima',
            'recipientPhone' => 'nomor penerima',
            'addressLine' => 'alamat',
            'notes' => 'catatan',
        ];
    }

    public function placeOrder(CheckoutService $checkout): mixed
    {
        $this->errorMessage = null;
        $this->validate();

        [$courierCode, $courierService] = array_pad(explode('|', $this->courierKey, 2), 2, '');

        try {
            $order = $checkout->placeWebOrder(Cart::items(), [
                'name' => trim($this->name),
                'phone' => $this->phone,
                'email' => $this->email ?: null,
                'fulfillment' => $this->fulfillment,
                'recipient_name' => $this->differentRecipient ? trim($this->recipientName) : trim($this->name),
                'recipient_phone' => $this->differentRecipient ? $this->recipientPhone : $this->phone,
                'address_line' => $this->fulfillment === 'delivery' ? trim($this->addressLine) : null,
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
        ])->layoutData(['noindex' => true]);
    }
}
