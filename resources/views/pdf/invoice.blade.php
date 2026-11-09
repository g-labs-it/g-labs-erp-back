<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Invoice - {{ $invoice->code }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }

        .header-table {
            width: 100%;
            margin-bottom: 40px;
        }

        .logo-box {
            max-height: 100px;
            max-width: 250px;
            margin-bottom: 16px;
            display: block;
        }

        .business-name {
            font-size: 24px;
            font-weight: bold;
            color: #1e293b;
            margin: 0;
        }

        .doc-type {
            font-size: 48px;
            font-weight: 900;
            color: #e2e8f0;
            margin: 0 0 8px 0;
            text-transform: uppercase;
            letter-spacing: -1px;
            text-align: right;
        }

        .doc-info {
            font-size: 14px;
            font-weight: 600;
            color: #64748b;
            text-align: right;
            margin: 0;
            letter-spacing: 0.5px;
        }

        .doc-date {
            font-size: 14px;
            font-weight: 500;
            color: #94a3b8;
            text-align: right;
            margin: 0;
        }

        .info-table {
            width: 100%;
            margin-bottom: 40px;
            border-top: 1px solid #f1f5f9;
            padding-top: 20px;
        }

        .section-title {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 2px;
            font-weight: bold;
            color: #94a3b8;
            margin-bottom: 8px;
            margin-top: 0;
        }

        .customer-name {
            font-weight: bold;
            color: #1e293b;
            font-size: 20px;
            margin: 0 0 4px 0;
        }

        .customer-detail {
            color: #64748b;
            font-weight: 500;
            margin: 0 0 2px 0;
            font-size: 14px;
        }

        .payment-info {
            font-size: 14px;
            color: #475569;
            line-height: 1.6;
            white-space: pre-wrap;
            text-align: right;
        }

        .items-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 40px;
        }

        .items-table th {
            border-bottom: 2px solid #1e293b;
            color: #1e293b;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-weight: bold;
            padding: 12px 12px 12px 0;
        }

        .items-table th.text-left {
            text-align: left;
        }

        .items-table th.text-right {
            text-align: right;
        }

        .items-table td {
            padding: 16px 12px 16px 0;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
            color: #334155;
        }

        .item-name {
            font-weight: bold;
            color: #1e293b;
            margin: 0;
        }

        .td-price,
        .td-qty {
            text-align: right;
        }

        .td-discount {
            text-align: right;
            color: var(--theme-color);
        }

        .td-total {
            text-align: right;
            font-weight: bold;
            color: #0f172a;
        }

        .totals-container {
            width: 100%;
            border-top: 1px solid #f1f5f9;
            padding-top: 20px;
            margin-top: 40px;
        }

        .totals-table {
            width: 380px;
            float: right;
            border-collapse: collapse;
        }

        .totals-table td {
            padding: 8px 0;
        }

        .totals-label {
            color: #64748b;
            font-weight: 500;
            text-align: left;
        }

        .totals-value {
            text-align: right;
        }

        .totals-label.discount-label,
        .totals-value.discount-value {
            color: var(--theme-color);
        }

        .totals-divider td {
            border-bottom: 1px solid #e2e8f0;
            height: 16px;
        }

        .grand-total-label {
            font-size: 20px;
            font-weight: 800;
            color: #1e293b;
            padding-top: 16px;
            white-space: nowrap;
        }

        .grand-total-value {
            font-size: 32px;
            font-weight: 900;
            color: #0f172a;
            padding-top: 16px;
            text-align: right;
            white-space: nowrap;
        }

        .terms-section {
            margin-top: 10px;
            border-top: 1px solid #f1f5f9;
            padding-top: 20px;
            clear: both;
        }

        .terms-text {
            font-size: 12px;
            color: #94a3b8;
            line-height: 1.6;
            white-space: pre-wrap;
        }

        .discount-percentage {
            font-size: 11px;
            display: block;
            margin-bottom: 2px;
            opacity: 0.8;
        }

        .bank-details-container {
            width: 100%;
            margin-top: 30px;
            clear: both;
        }
    </style>
</head>

<body>
@php
    $isPaid = $order->payment_status === \App\Constants\OrderConstant::PAYMENT_STATUS_PAID;
    $balanceDue = max(0, round((float)$order->total - (float)$order->paid_amount, 2));
    $isPercentage = fn($type) => (int)$type === \App\Constants\OrderConstant::DISCOUNT_TYPE_PERCENTAGE;
    $quantity = fn($value) => rtrim(rtrim(number_format((float)$value, 3, '.', ''), '0'), '.');
    $money = fn($value) => $currency . ' ' . number_format((float)$value, 2);

    $tenantPhones = implode(' / ', array_filter((array)$tenant->phone));
    $tenantAddress = implode(', ', array_filter([$tenant->address, $tenant->city]));

    $customer = $order->customer;
    $billToName = $customer->name ?? $order->recipient_name;
    $billToAddress = $customer
        ? implode(', ', array_filter([$customer->address, $customer->city]))
        : implode(', ', array_filter([$order->delivery_address, $order->city]));
    $billToPhone = $customer->phone ?? $order->recipient_phone;
@endphp
<style>
    :root {
        --theme-color: {{ $themeColor }}
            ;
    }

    .td-discount,
    .totals-label.discount-label,
    .totals-value.discount-value {
        color: {{ $themeColor }}
                                !important;
    }
</style>

<table class="header-table">
    <tr>
        <td style="vertical-align: top;">
            @if($logo)
                <img src="{{ $logo }}" class="logo-box" alt="Logo">
            @else
                <p class="business-name">{{ $tenant->name }}</p>
            @endif
        </td>
        <td style="vertical-align: top; text-align: right;">
            <h1 class="doc-type">INVOICE</h1>
            <p class="doc-info">#{{ $invoice->code }}</p>
            <p class="doc-date">{{ $invoice->issued_at->format('Y-m-d') }}</p>
            <p class="doc-date">Order {{ $order->code }}</p>
        </td>
    </tr>
</table>

<table class="info-table">
    <tr>
        <td style="vertical-align: top; width: 50%;">
            <h3 class="section-title">Bill From</h3>
            <p class="customer-name">{{ $tenant->name }}</p>
            @if($tenantAddress)
                <p class="customer-detail">{{ $tenantAddress }}</p>
            @endif
            @if($tenantPhones)
                <p class="customer-detail">{{ $tenantPhones }}</p>
            @endif
            @if($tenant->email)
                <p class="customer-detail">{{ $tenant->email }}</p>
            @endif
        </td>
        <td style="vertical-align: top; width: 50%; text-align: right;">
            <h3 class="section-title">Bill To</h3>
            <p class="customer-name">{{ $billToName }}</p>
            @if($billToAddress)
                <p class="customer-detail">{{ $billToAddress }}</p>
            @endif
            @if($billToPhone)
                <p class="customer-detail">{{ $billToPhone }}</p>
            @endif
            @if($customer && $customer->email)
                <p class="customer-detail">{{ $customer->email }}</p>
            @endif
        </td>
    </tr>
</table>

@php
    $hasItemDescriptions = $order->items->contains(fn($i) => filled($i->variant_name));
    $lineDiscountsEnabled = $order->items->contains(fn($i) => (float)$i->discount > 0);
@endphp
<table class="items-table">
    <thead>
    <tr>
        <th class="text-left">Item</th>
        @if($hasItemDescriptions)
            <th class="text-left">Description</th>
        @endif
        <th class="text-right" style="width: 100px;">Price</th>
        <th class="text-right" style="width: 60px;">Qty</th>
        @if($lineDiscountsEnabled)
            <th class="text-right" style="width: 100px;">Discount</th>
        @endif
        <th class="text-right" style="width: 120px;">Total</th>
    </tr>
    </thead>
    <tbody>
    @foreach($order->items as $item)
        <tr>
            <td>
                <p class="item-name">{{ $item->product_name }}</p>
            </td>
            @if($hasItemDescriptions)
                <td>{{ $item->variant_name }}</td>
            @endif
            <td class="td-price">{{ $money($item->unit_price) }}</td>
            <td class="td-qty">{{ $quantity($item->quantity) }}</td>
            @if($lineDiscountsEnabled)
                <td class="td-discount">
                    @if((float)$item->discount > 0)
                        @if($isPercentage($item->discount_type))
                            <span class="discount-percentage">(* {{ (float)$item->discount_value }}%)</span>
                        @endif
                        -{{ $money($item->discount) }}
                    @else
                        -
                    @endif
                </td>
            @endif
            <td class="td-total">{{ $money($item->line_total) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>

<div class="totals-container">
    <table class="totals-table">
        <tr>
            <td class="totals-label">Subtotal</td>
            <td class="totals-value">{{ $money($order->subtotal) }}</td>
        </tr>
        @if((float)$order->discount > 0)
            <tr>
                <td class="totals-label discount-label">Discount
                    @if($isPercentage($order->discount_type))
                        <span class="discount-percentage">(* {{ (float)$order->discount_value }}%)</span>
                    @endif
                </td>
                <td class="totals-value discount-value">-{{ $money($order->discount) }}</td>
            </tr>
        @endif
        @if((float)$order->delivery_fee > 0)
            <tr>
                <td class="totals-label">Delivery Fee</td>
                <td class="totals-value">{{ $money($order->delivery_fee) }}</td>
            </tr>
        @endif
        <tr class="totals-divider">
            <td colspan="2"></td>
        </tr>
        <tr>
            <td class="grand-total-label">Grand Total</td>
            <td class="grand-total-value">{{ $money($order->total) }}</td>
        </tr>
        <tr>
            <td class="totals-label" style="padding-top: 16px;">Paid Amount</td>
            <td class="totals-value" style="padding-top: 16px; color: #16a34a; font-weight: bold;">
                -{{ $money($order->paid_amount) }}</td>
        </tr>
        @if($balanceDue > 0)
            <tr class="totals-divider">
                <td colspan="2"></td>
            </tr>
            <tr>
                <td class="grand-total-label" style="font-size: 16px;">Balance Due</td>
                <td class="grand-total-value" style="font-size: 24px; color: #dc2626;">
                    {{ $money($balanceDue) }}</td>
            </tr>
        @endif

    </table>
    <div style="clear: both;"></div>
</div>
<div class="bank-details-container" style="margin-top: 60px; clear: both;">
    @if($isPaid && $paidStamp)
        <div style="text-align: left;">
            <img src="{{ $paidStamp }}" style="max-height: 130px; width: auto;" alt="PAID">
        </div>
    @elseif($setting->invoice_bank_details)
        <h3 class="section-title">Payment Info</h3>
        @php
            $blocks = preg_split("/\R\s*\R/", trim($setting->invoice_bank_details));
        @endphp

        <table style="width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 0;">
            @foreach(array_chunk($blocks, 2) as $row)
                <tr>
                    @foreach($row as $block)
                        <td style="vertical-align: top; width: 48%; padding-bottom: 20px; padding-right: 10px;">
                            <div style="font-size: 13px; color: #475569; line-height: 1.5; white-space: pre-line;">
                                {!! str_replace(
                        ['Bank:', 'Account No:', 'Name:', 'Branch:', 'Bank ', 'Account No ', 'Name ', 'Branch '],
                        ['<strong>Bank:</strong>', '<strong>Account No:</strong>', '<strong>Name:</strong>', '<strong>Branch:</strong>', '<strong>Bank </strong>', '<strong>Account No </strong>', '<strong>Name </strong>', '<strong>Branch </strong>'],
                        e(trim($block))
                    ) !!}
                            </div>
                        </td>
                    @endforeach
                    @if(count($row) < 2)
                        <td style="width: 50%;"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</div>
@if($setting->invoice_terms && !$isPaid)
    <div class="terms-section">
        <h3 class="section-title">Terms & Conditions</h3>
        <div class="terms-text">{{ $setting->invoice_terms }}</div>
    </div>
@endif
@if($order->payments->count() > 0)
    <div class="payments-container" style="margin-top: 40px; clear: both; page-break-inside: avoid;">
        <h3 class="section-title">Payment History</h3>
        <table class="items-table">
            <thead>
            <tr>
                <th class="text-left">Date</th>
                <th class="text-left">Amount</th>
                <th class="text-left">Method</th>
                <th class="text-left">Remarks</th>
            </tr>
            </thead>
            <tbody>
            @foreach($order->payments as $payment)
                @php
                    $remarks = implode(' · ', array_filter([
                        $payment->description,
                        $payment->reference ? 'Ref: ' . $payment->reference : null,
                    ]));
                @endphp
                <tr>
                    <td>{{ $payment->paid_at->format('Y-m-d') }}</td>
                    <td>{{ $money($payment->amount) }}</td>
                    <td>{{ $payment->payment_method_label ?? '-' }}</td>
                    <td>{{ $remarks ?: '-' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
</body>

</html>
