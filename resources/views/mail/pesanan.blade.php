{{-- Email status pesanan (App\Notifications\EmailPesanan). Markdown: jangan beri indentasi di isi komponen, nanti jadi blok code. --}}
<x-mail::message>
# {{ $judul }}

Halo, {{ $order->customer_name }}!

@foreach ($paragraf as $p)
{{ $p }}

@endforeach
@if ($rincian)
<x-mail::table>
| Camilan | Jumlah | Harga |
|:--|:--:|--:|
@foreach ($order->items as $item)
| {{ $item->name }} | {{ $item->qty }} | {{ \App\Support\Money::rupiah($item->line_total) }} |
@endforeach
@if ((int) $order->discount > 0)
| Potongan | | -{{ \App\Support\Money::rupiah($order->discount) }} |
@endif
@if ($order->fulfillment === \App\Enums\Fulfillment::Pickup)
| Ambil sendiri | | Rp0 |
@else
| Ongkir {{ trim($order->courier_name.' '.$order->courier_service) }} | | {{ \App\Support\Money::rupiah($order->shipping_cost) }} |
@endif
| **Total** | | **{{ \App\Support\Money::rupiah($order->total) }}** |
</x-mail::table>
@endif
@if ($tombol)
<x-mail::button :url="$tombol['url']">
{{ $tombol['label'] }}
</x-mail::button>
@endif
@foreach ($penutup as $p)
{{ $p }}

@endforeach
Salam,<br>
{{ $toko }}
</x-mail::message>
