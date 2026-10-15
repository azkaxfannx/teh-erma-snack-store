<?php

namespace App\Livewire\Kasir;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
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
use App\Support\Settings;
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
 */
#[Layout('layouts.kasir')]
#[Title('Kasir')]
class KasirPage extends Component
{
    public string $screen = 'jual';

    /** @var array<int,int> product_id => qty */
    public array $cart = [];

    public string $search = '';

    public ?int $categoryId = null;

    public string $customerName = '';

    public int $openingCash = 0;

    public ?int $warehouseId = null;

    public ?int $orderId = null;

    public ?int $paymentId = null;

    public int $cashReceived = 0;

    public int $countedCash = 0;

    public string $closeNotes = '';

    public ?string $errorMessage = null;

    public ?array $closedSummary = null;

    public function mount(): void
    {
        $this->warehouseId = (int) (Settings::get('stock.web_warehouse_id') ?: Warehouse::default()->id);
    }

    #[Computed]
    public function shift(): ?PosShift
    {
        return app(PosService::class)->activeShift(auth()->user());
    }

    #[Computed]
    public function products(): Collection
    {
        return Product::query()
            ->where('is_active', true)
            ->when($this->categoryId, fn ($q) => $q->where('category_id', $this->categoryId))
            ->when(trim($this->search) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'like', '%'.trim($this->search).'%')
                ->orWhere('sku', 'like', '%'.trim($this->search).'%')))
            ->orderBy('sort_order')->orderBy('name')
            ->get();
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
        $this->validate([
            'openingCash' => ['required', 'integer', 'min:0', 'max:100000000'],
            'warehouseId' => ['required', 'integer', 'exists:warehouses,id'],
        ], [], ['openingCash' => 'kas awal']);

        try {
            $pos->openShift(auth()->user(), (int) $this->warehouseId, (int) $this->openingCash);
        } catch (CheckoutException $e) {
            $this->errorMessage = $e->getMessage();
        }
        unset($this->shift);
    }

    public function add(int $productId): void
    {
        $this->cart[$productId] = ($this->cart[$productId] ?? 0) + 1;
        $this->errorMessage = null;
        unset($this->quote);
    }

    public function decrement(int $productId): void
    {
        if (! isset($this->cart[$productId])) {
            return;
        }
        $this->cart[$productId]--;
        if ($this->cart[$productId] <= 0) {
            unset($this->cart[$productId]);
        }
        unset($this->quote);
    }

    public function removeLine(int $productId): void
    {
        unset($this->cart[$productId]);
        unset($this->quote);
    }

    public function clearCart(): void
    {
        $this->cart = [];
        $this->customerName = '';
        unset($this->quote);
    }

    /** Buat pesanan kasir lalu pindah ke layar tunai atau QRIS. */
    public function checkout(string $method, PosService $pos): void
    {
        $this->errorMessage = null;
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
                $this->cashReceived = 0;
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
        if ($this->cashReceived < $order->total) {
            $this->errorMessage = 'Uang diterima kurang dari total.';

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
        $this->countedCash = 0;
        $this->closedSummary = null;
    }

    public function closeShift(PosService $pos): void
    {
        $this->validate(['countedCash' => ['required', 'integer', 'min:0']], [], ['countedCash' => 'uang di laci']);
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
        ]);
    }
}
