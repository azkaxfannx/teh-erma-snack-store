<?php

namespace App\Livewire\Kasir;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Exceptions\PaymentNotStoppedException;
use App\Livewire\Concerns\PenandaKolom;
use App\Models\Category;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PosShift;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\PosService;
use App\Services\Pricing\OrderPricing;
use App\Services\Pricing\PriceQuote;
use App\Services\StockService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Layar kasir tablet: buka shift, pilih produk, bayar tunai atau QRIS dinamis, struk, tutup shift.
 * Langkah layar: 'jual' (grid + keranjang), 'tunai', 'qris', 'lunas', 'tutup'.
 *
 * Interaksi layar jual diurus browser (heuristic STANDAR BF): saring kategori, cari, tambah, kurang, dan total dihitung
 * Alpine (resources/js/kasir.js) dari data produk yang dirender sekali. Keranjang baru dikirim ke server saat tombol
 * Tunai atau QRIS ditekan, dan kembalian di layar tunai juga dihitung di browser.
 */
#[Layout('components.layouts.kasir')]
#[Title('Kasir')]
class KasirPage extends Component
{
    use PenandaKolom;

    public string $screen = 'jual';

    /** @var array<int,int> product_id => qty, keranjang terakhir yang dikirim browser (dipakai lagi saat kembali ke layar jual) */
    public array $cart = [];

    public string $customerName = '';

    public ?int $openingCash = null;

    public ?int $warehouseId = null;

    public ?int $orderId = null;

    public ?int $paymentId = null;

    public ?int $cashReceived = null;

    public ?int $countedCash = null;

    public string $closeNotes = '';

    public ?string $errorMessage = null;

    public ?array $closedSummary = null;

    public function mount(): void
    {
        $this->warehouseId = app(StockService::class)->webWarehouseId();
    }

    #[Computed]
    public function shift(): ?PosShift
    {
        return app(PosService::class)->activeShift(auth()->user());
    }

    /** Semua produk aktif, dirender sekali; saring kategori dan cari dikerjakan Alpine di browser. */
    #[Computed]
    public function products(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get();
    }

    /**
     * Data produk untuk Alpine: cukup untuk menampilkan tile, baris keranjang, dan total tanpa bertanya ke server.
     * Harga = harga ecer, sama dengan OrderPricing::quote() pembeli umum yang dipakai PosService saat membuat pesanan.
     *
     * @return list<array{id:int, nama:string, sku:?string, kategori:?int, harga:int, stok:int}>
     */
    public function produkData(): array
    {
        return $this->products->map(fn (Product $p): array => [
            'id' => $p->id,
            'nama' => $p->name,
            'sku' => $p->sku,
            'kategori' => $p->category_id,
            'harga' => (int) $p->price,
            'stok' => (int) ($this->stockMap[$p->id] ?? 0),
        ])->values()->all();
    }

    /**
     * Aturan semua form layar kasir dalam satu tempat: dipakai validate() tiap aksi DAN penanda kolom di layar
     * (heuristic STANDAR U).
     *
     * @return array<string, mixed>
     */
    protected function rules(): array
    {
        return [
            'warehouseId' => ['required', 'integer', 'exists:warehouses,id'],
            'openingCash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'customerName' => ['nullable', 'string', 'max:100'],
            'cashReceived' => ['required', 'integer', 'min:0', 'max:100000000'],
            'countedCash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'closeNotes' => ['nullable', 'string', 'max:500'],
        ];
    }

    /** @return array<string, string> */
    protected function validationAttributes(): array
    {
        return [
            'warehouseId' => 'lokasi stok', 'openingCash' => 'kas awal', 'customerName' => 'nama pembeli',
            'cashReceived' => 'uang diterima', 'countedCash' => 'uang di laci', 'closeNotes' => 'catatan',
        ];
    }

    /** @param list<string> $fields */
    private function validateFields(array $fields): void
    {
        $this->validate(array_intersect_key($this->rules(), array_flip($fields)));
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->active()->get();
    }

    /** @return array<int,int> */
    #[Computed]
    public function stockMap(): array
    {
        $warehouse = $this->shift?->warehouse_id ?? $this->warehouseId;

        return app(StockService::class)->availableMap($this->products->pluck('id')->all(), $warehouse);
    }

    #[Computed]
    public function quote(): PriceQuote
    {
        return app(OrderPricing::class)->quote($this->cart, onlyVisible: false);
    }

    #[Computed]
    public function order(): ?Order
    {
        return $this->orderId ? Order::query()->with(['items', 'payments'])->find($this->orderId) : null;
    }

    #[Computed]
    public function payment(): ?Payment
    {
        return $this->paymentId ? Payment::query()->find($this->paymentId) : null;
    }

    public function openShift(PosService $pos): void
    {
        $this->validateFields(['openingCash', 'warehouseId']);

        try {
            $pos->openShift(auth()->user(), (int) $this->warehouseId, (int) $this->openingCash);
        } catch (CheckoutException $e) {
            $this->errorMessage = $e->getMessage();
        }
        unset($this->shift);
    }

    /**
     * Buat pesanan kasir dari keranjang yang dikirim browser ({product_id: qty}), lalu pindah ke layar tunai atau QRIS.
     * Stok dan harga dicek ulang PosService; keranjang disimpan supaya tetap ada kalau kasir kembali ke layar jual.
     *
     * @param  array<int|string, mixed>  $items
     */
    public function checkout(string $method, PosService $pos, array $items = []): void
    {
        $this->errorMessage = null;
        $this->validateFields(['customerName']);
        $this->cart = collect($items)
            ->mapWithKeys(fn (mixed $qty, int|string $id): array => [(int) $id => (int) $qty])
            ->filter(fn (int $qty, int $id): bool => $id > 0 && $qty > 0)
            ->all();
        unset($this->quote);

        $shift = $this->shift;
        if (! $shift) {
            $this->errorMessage = 'Buka kasir dulu.';

            return;
        }
        if ($this->cart === []) {
            $this->errorMessage = 'Keranjang masih kosong.';

            return;
        }

        try {
            if (! $this->orderId || $this->order?->status !== OrderStatus::PendingPayment) {
                $order = $pos->createOrder($shift, $this->cart, trim($this->customerName) ?: null);
                $this->orderId = $order->id;
            }

            if ($method === 'qris') {
                $payment = $pos->startQris($this->order);
                $this->paymentId = $payment->id;
                $this->screen = 'qris';
            } else {
                $this->cashReceived = null;
                $this->resetValidation('cashReceived');
                $this->screen = 'tunai';
            }
        } catch (InsufficientStockException $e) {
            $this->errorMessage = "Stok {$e->productName} tinggal {$e->available}.";
        } catch (CheckoutException $e) {
            $this->errorMessage = $e->getMessage();
        }

        unset($this->order, $this->payment);
    }

    public function payCash(PosService $pos): void
    {
        $this->errorMessage = null;
        $order = $this->order;
        if (! $order) {
            return;
        }
        $this->validateFields(['cashReceived']);
        if ($this->cashReceived < $order->total) {
            $this->addError('cashReceived', 'Uang diterima kurang '.\App\Support\Money::rupiah($order->total - $this->cashReceived).' dari total.');

            return;
        }

        try {
            $payment = $pos->payCash($order, (int) $this->cashReceived, auth()->user());
            $this->paymentId = $payment->id;
            $this->screen = 'lunas';
        } catch (InsufficientStockException $e) {
            $this->errorMessage = "Stok {$e->productName} tinggal {$e->available}. Kurangi jumlahnya dulu.";
        } catch (CheckoutException $e) {
            $this->errorMessage = $e->getMessage();
        }
        unset($this->order, $this->payment, $this->stockMap);
    }

    /** Dipanggil wire:poll tiap 2 detik selama QR tampil. Baca database; tanya Midtrans paling sering tiap 8 detik. */
    public function checkQris(PosService $pos): void
    {
        $payment = $this->payment;
        if (! $payment || $this->screen !== 'qris') {
            return;
        }

        if ($payment->status === PaymentStatus::Pending && Cache::add('kasir-qris-sync:'.$payment->id, 1, now()->addSeconds(8))) {
            $payment = $pos->refreshQris($payment);
        }

        if ($payment->status === PaymentStatus::Paid) {
            $this->screen = 'lunas';
        } elseif ($payment->status !== PaymentStatus::Pending) {
            $this->errorMessage = 'QRIS '.$payment->status->getLabel().'. Buat QR baru atau terima tunai.';
            $this->screen = 'jual';
            $this->orderId = null;
            $this->paymentId = null;
        }
        unset($this->payment, $this->order);
    }

    public function cancelQris(PosService $pos): void
    {
        $payment = $this->payment;
        if ($payment) {
            try {
                $pos->cancelQris($payment, 'Dibatalkan kasir');
            } catch (PaymentNotStoppedException $e) {
                // QR masih hidup di Midtrans: tetap di layar QR supaya kasir tahu pembeli masih bisa membayarnya
                $this->errorMessage = $e->getMessage();
                unset($this->payment, $this->order);

                return;
            } catch (CheckoutException $e) {
                $this->errorMessage = $e->getMessage();
                $this->screen = 'lunas';
                unset($this->payment, $this->order);

                return;
            }
        }

        $this->orderId = null;
        $this->paymentId = null;
        $this->screen = 'jual';
        unset($this->payment, $this->order, $this->stockMap);
    }

    public function backToCart(): void
    {
        $this->screen = 'jual';
        $this->errorMessage = null;
    }

    public function newSale(): void
    {
        $this->reset(['cart', 'customerName', 'orderId', 'paymentId', 'cashReceived', 'errorMessage']);
        $this->screen = 'jual';
        unset($this->quote, $this->order, $this->payment, $this->stockMap);
    }

    public function startClose(): void
    {
        $this->screen = 'tutup';
        $this->countedCash = null;
        $this->closeNotes = '';
        $this->closedSummary = null;
        $this->resetValidation(['countedCash', 'closeNotes']);
    }

    public function closeShift(PosService $pos): void
    {
        $this->validateFields(['countedCash', 'closeNotes']);
        $shift = $this->shift;
        if (! $shift) {
            return;
        }

        try {
            $closed = $pos->closeShift($shift, (int) $this->countedCash, trim($this->closeNotes) ?: null);
        } catch (CheckoutException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->closedSummary = [
            'opening' => (int) $closed->opening_cash,
            'cash' => $closed->cashSales(),
            'qris' => $closed->qrisSales(),
            'expected' => (int) $closed->expected_cash,
            'counted' => (int) $closed->counted_cash,
            'difference' => (int) $closed->difference,
            'orders' => $closed->orders()->whereIn('status', ['paid', 'completed'])->count(),
        ];
        $this->newSale();
        $this->screen = 'tutup';
        unset($this->shift);
    }

    public function render(): View
    {
        return view('livewire.kasir.kasir-page', [
            'warehouses' => Warehouse::query()->where('is_active', true)->orderBy('name')->get(),
        ])->layoutData(['appBar' => false]); // layar kasir penuh: app kasir Android tidak menggambar app bar di atasnya
    }
}
