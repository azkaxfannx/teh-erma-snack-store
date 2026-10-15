{{-- Struk 58 mm untuk printer thermal (cetak dari browser tablet). Halaman mandiri tanpa Vite supaya cepat dan rapi saat print. --}}
@php
    use App\Support\Money;
    use App\Support\Settings;
    $bayar = $order->payments->firstWhere('status', \App\Enums\PaymentStatus::Paid) ?? $order->payments->sortByDesc('id')->first();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Struk {{ $order->code }}</title>
    <style>
        @page { size: 58mm auto; margin: 0; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #eee; font-family: ui-monospace, "Courier New", monospace; color: #000; }
        .struk { width: 58mm; margin: 12px auto; padding: 3mm; background: #fff; font-size: 11px; line-height: 1.35; }
        .tengah { text-align: center; }
        .tebal { font-weight: 700; }
        .garis { border-top: 1px dashed #000; margin: 4px 0; }
        .baris { display: flex; justify-content: space-between; gap: 6px; }
        .kecil { font-size: 10px; }
        .aksi { text-align: center; margin: 12px 0; font-family: system-ui, sans-serif; }
        .aksi button { padding: 10px 20px; font-size: 15px; font-weight: 700; border: 2px solid #602a78; border-radius: 999px; background: #ffb55c; color: #602a78; }
        @media print { body { background: #fff; } .struk { margin: 0; } .aksi { display: none; } }
    </style>
</head>
<body>
    <div class="aksi"><button type="button" onclick="window.print()">Cetak struk</button></div>
    <div class="struk">
        <div class="tengah tebal">{{ Settings::storeName() }}</div>
        <div class="tengah kecil">{{ Settings::fullAddress() }}</div>
        <div class="tengah kecil">WA {{ \App\Support\Phone::display(Settings::whatsapp()) }}</div>
        <div class="garis"></div>
        <div class="baris kecil"><span>{{ $order->code }}</span><span>{{ $order->created_at->format('d/m/y H:i') }}</span></div>
        <div class="kecil">Kasir: {{ $order->creator?->name ?? '-' }}</div>
        @if ($order->customer_name && $order->customer_name !== 'Pelanggan')
            <div class="kecil">Pembeli: {{ $order->customer_name }}</div>
        @endif
        <div class="garis"></div>
        @foreach ($order->items as $item)
            <div>{{ $item->name }}</div>
            <div class="baris"><span>{{ $item->qty }} x {{ number_format($item->price, 0, ',', '.') }}</span><span>{{ number_format($item->line_total, 0, ',', '.') }}</span></div>
        @endforeach
        <div class="garis"></div>
        @if ($order->discount > 0)
            <div class="baris"><span>Potongan</span><span>-{{ number_format($order->discount, 0, ',', '.') }}</span></div>
        @endif
        <div class="baris tebal"><span>TOTAL</span><span>{{ Money::rupiah($order->total) }}</span></div>
        @if ($bayar)
            <div class="baris"><span>{{ $bayar->channelLabel() }}</span><span>{{ number_format($bayar->cash_received ?: $bayar->amount, 0, ',', '.') }}</span></div>
            @if ($bayar->change_amount)
                <div class="baris"><span>Kembali</span><span>{{ number_format($bayar->change_amount, 0, ',', '.') }}</span></div>
            @endif
        @endif
        <div class="garis"></div>
        <div class="tengah kecil">Terima kasih, selamat ngemil!</div>
        <div class="tengah kecil">Pesan online: {{ preg_replace('#^https?://#', '', rtrim(config('app.url'), '/')) }}</div>
    </div>
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 300));</script>
</body>
</html>
