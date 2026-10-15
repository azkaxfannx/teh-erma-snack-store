<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Label Pengiriman - {{ strtoupper($order->code) }}</title>
    <style>
        @page {
            size: 100mm 150mm;
            margin: 4mm;
        }
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            color: #111827;
            background: #f9fafb;
            font-size: 11px;
            line-height: 1.3;
            padding: 10px;
        }
        .label-card {
            background: #ffffff;
            border: 2px solid #111827;
            border-radius: 4px;
            padding: 8px;
            max-width: 92mm;
            margin: 0 auto;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #111827;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .courier-box {
            font-size: 14px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .courier-service {
            font-size: 11px;
            font-weight: normal;
        }
        .order-code {
            text-align: right;
            font-size: 14px;
            font-weight: bold;
            letter-spacing: 0.5px;
        }
        .weight-box {
            font-size: 11px;
            color: #374151;
            text-align: right;
        }
        .section {
            border-bottom: 1px dashed #4b5563;
            padding-bottom: 6px;
            margin-bottom: 6px;
        }
        .section-title {
            font-size: 9px;
            font-weight: bold;
            color: #4b5563;
            text-transform: uppercase;
            margin-bottom: 2px;
        }
        .party-name {
            font-size: 12px;
            font-weight: bold;
        }
        .party-phone {
            font-size: 11px;
            color: #1f2937;
            margin-bottom: 2px;
        }
        .party-address {
            font-size: 10.5px;
            color: #1f2937;
        }
        .items-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10px;
            margin-top: 4px;
        }
        .items-table th, .items-table td {
            text-align: left;
            padding: 2px 0;
        }
        .items-table td.qty {
            text-align: right;
            width: 30px;
            font-weight: bold;
        }
        .no-print {
            text-align: center;
            margin-bottom: 15px;
        }
        .btn-print {
            background-color: #602a78;
            color: #ffffff;
            border: none;
            padding: 8px 16px;
            font-size: 13px;
            font-weight: bold;
            border-radius: 4px;
            cursor: pointer;
        }
        .btn-print:hover {
            background-color: #4c1d63;
        }
        @media print {
            body {
                background: #ffffff;
                padding: 0;
            }
            .label-card {
                border: 2px solid #000000;
                max-width: 100%;
                margin: 0;
                padding: 6px;
            }
            .no-print {
                display: none !important;
            }
        }
    </style>
</head>
<body>
    <div class="no-print">
        <button class="btn-print" onclick="window.print()">Cetak Label</button>
    </div>

    <div class="label-card">
        <div class="header">
            <div>
                <div class="courier-box">
                    {{ $order->courier_name ?: 'KURIR' }}
                </div>
                @if($order->courier_service)
                    <div class="courier-service">{{ $order->courier_service }}</div>
                @endif
            </div>
            <div>
                <div class="order-code">{{ strtoupper($order->code) }}</div>
                <div class="weight-box">Berat: {{ $order->total_weight_gram ?? 0 }} gram</div>
            </div>
        </div>

        <div class="section">
            <div class="section-title">PENERIMA:</div>
            <div class="party-name">{{ $order->recipient_name ?: $order->customer_name }}</div>
            <div class="party-phone">{{ \App\Support\Phone::display($order->recipient_phone ?: $order->customer_phone) }}</div>
            <div class="party-address">{{ $order->fullAddress() }}</div>
        </div>

        <div class="section">
            <div class="section-title">PENGIRIM:</div>
            <div class="party-name">{{ \App\Support\Settings::storeName() }}</div>
            @if(\App\Support\Settings::whatsapp())
                <div class="party-phone">WhatsApp: {{ \App\Support\Phone::display(\App\Support\Settings::whatsapp()) }}</div>
            @endif
            <div class="party-address">{{ \App\Support\Settings::fullAddress() }}</div>
        </div>

        <div class="section" style="border-bottom: none; margin-bottom: 0; padding-bottom: 0;">
            <div class="section-title">ISI PAKET:</div>
            <table class="items-table">
                <tbody>
                    @foreach($order->items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td class="qty">x {{ $item->qty }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
