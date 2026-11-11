<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Order Labels</title>
    <style>
        @page {
            margin: 6mm;
        }

        body {
            margin: 0;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            font-size: 11px;
            color: #1f2937;
        }

        .page {
            width: 100%;
            border-collapse: separate;
            border-spacing: 3mm;
        }

        .page-break {
            page-break-after: always;
        }

        .label {
            width: 50%;
            height: 136mm;
            padding: 0;
            vertical-align: top;
            border: 1px dashed #9ca3af;
        }

        .label-inner {
            padding: 4mm;
        }

        .header {
            width: 100%;
            border-collapse: collapse;
        }

        .logo {
            max-width: 32mm;
            max-height: 14mm;
        }

        .business-name {
            font-size: 14px;
            font-weight: bold;
        }

        .waybill {
            text-align: right;
            vertical-align: top;
        }

        .waybill-caption {
            font-size: 9px;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .waybill-number {
            font-size: 15px;
            font-weight: bold;
        }

        hr {
            border: none;
            border-top: 1px solid #d1d5db;
            margin: 2.5mm 0;
        }

        .section-title {
            font-size: 9px;
            font-weight: bold;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin: 0 0 1mm 0;
        }

        .recipient-name {
            font-size: 14px;
            font-weight: bold;
            margin: 0 0 1mm 0;
        }

        .recipient-line {
            font-size: 12px;
            margin: 0 0 0.8mm 0;
        }

        .from-line {
            margin: 0 0 0.6mm 0;
        }

        .muted {
            color: #6b7280;
        }

        .amount {
            text-align: center;
            font-size: 16px;
            font-weight: bold;
            padding: 2mm 0;
            border: 1.5px solid #1f2937;
            margin: 0 0 2.5mm 0;
        }

        .barcode {
            text-align: center;
        }

        .barcode img {
            height: 13mm;
            max-width: 80mm;
        }

        .barcode-text {
            font-size: 11px;
            letter-spacing: 1px;
            margin-top: 0.5mm;
        }
    </style>
</head>
<body>
@php
    $tenantPhones = implode(' / ', array_filter((array)$tenant->phone));
    $tenantAddress = implode(', ', array_filter([$tenant->address, $tenant->city]));
    $pages = $labels->chunk(4);
@endphp

@foreach($pages as $pageLabels)
    <table class="page {{ $loop->last ? '' : 'page-break' }}">
        @foreach($pageLabels->chunk(2) as $rowLabels)
            <tr>
                @foreach($rowLabels as $label)
                    @php
                        $order = $label['order'];
                        $phones = implode(' / ', array_filter([$order->recipient_phone, $order->recipient_phone_other]));
                        $isCod = $order->payment_method === \App\Constants\OrderConstant::PAYMENT_METHOD_COD;
                    @endphp
                    <td class="label">
                        <div class="label-inner">
                            <table class="header">
                                <tr>
                                    <td>
                                        @if($logo)
                                            <img src="{{ $logo }}" class="logo" alt="Logo">
                                        @else
                                            <span class="business-name">{{ $tenant->name }}</span>
                                        @endif
                                    </td>
                                    <td class="waybill">
                                        @if($label['isCourier'])
                                            <div class="waybill-caption">Waybill</div>
                                            <div
                                                class="waybill-number">{{ $order->courier_waybill ?: 'Not booked' }}</div>
                                        @else
                                            <div class="waybill-caption">Delivery</div>
                                            <div class="waybill-number">{{ $order->delivery_method_label }}</div>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <hr>

                            <p class="section-title">Recipient</p>
                            <p class="recipient-name">{{ $order->recipient_name }}</p>
                            @if($order->delivery_address)
                                <p class="recipient-line">{{ $order->delivery_address }}</p>
                            @endif
                            @if($order->city)
                                <p class="recipient-line">{{ $order->city }}</p>
                            @endif
                            <p class="recipient-line">{{ $phones }}</p>

                            <hr>

                            <p class="section-title">From</p>
                            <p class="from-line"><b>{{ $tenant->name }}</b></p>
                            @if($tenantAddress)
                                <p class="from-line">{{ $tenantAddress }}</p>
                            @endif
                            @if($tenantPhones)
                                <p class="from-line">{{ $tenantPhones }}</p>
                            @endif
                            <p class="from-line muted">
                                Order: {{ $order->code }}
                                @if($order->package_weight)
                                    &middot; {{ rtrim(rtrim(number_format((float)$order->package_weight, 3), '0'), '.') }}
                                kg
                                @endif
                            </p>
                            @if($label['description'])
                                <p class="from-line muted">{{ $label['description'] }}</p>
                            @endif

                            <hr>

                            <div class="amount">
                                @if($isCod && (float)$order->cod_amount > 0)
                                    COD: {{ $currency }} {{ number_format((float)$order->cod_amount, 2) }}
                                @else
                                    PAID
                                @endif
                            </div>

                            <div class="barcode">
                                <img src="{{ $label['barcode'] }}" alt="Barcode">
                                <div class="barcode-text">{{ $label['barcodeText'] }}</div>
                            </div>
                        </div>
                    </td>
                @endforeach
                @if($rowLabels->count() < 2)
                    <td style="width: 50%;"></td>
                @endif
            </tr>
        @endforeach
    </table>
@endforeach
</body>
</html>
