<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Supplier Bill - {{ $bill->code }}</title>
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
    // A bill the tenant makes for a supplier's finished production steps, laid out like its invoices
    $quantity = fn($value) => rtrim(rtrim(number_format((float)$value, 3, '.', ''), '0'), '.');
    $money = fn($value) => $currency . ' ' . number_format((float)$value, 2);
    $tenantPhones = implode(' / ', array_filter((array)$tenant->phone));
    $tenantAddress = implode(', ', array_filter([$tenant->address, $tenant->city]));
    $supplier = $bill->supplier;
    $supplierAddress = $supplier ? implode(', ', array_filter([$supplier->address, $supplier->city])) : '';
    $supplierPhones = $supplier ? implode(' / ', array_filter([$supplier->phone, $supplier->phone_other])) : '';
    $balanceDue = max(0, round((float)$bill->total - (float)$bill->paid_amount, 2));
    $isCancelled = $bill->status === \App\Constants\SupplierBillConstant::STATUS_CANCELLED;
    $perUnit = \App\Constants\ProductionOrderConstant::COST_PER_UNIT;
@endphp
<style>
    .td-step {
        color: #64748b;
        font-size: 13px;
    }

    .cancelled-banner {
        border: 2px solid #dc2626;
        color: #dc2626;
        font-weight: bold;
        text-align: center;
        padding: 8px;
        margin-bottom: 24px;
        letter-spacing: 2px;
    }
</style>
@if($isCancelled)
    <div class="cancelled-banner">CANCELLED</div>
@endif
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
            <h1 class="doc-type" style="font-size: 40px;">SUPPLIER BILL</h1>
            <p class="doc-info">#{{ $bill->code }}</p>
            <p class="doc-date">{{ $bill->bill_date->format('Y-m-d') }}</p>
        </td>
    </tr>
</table>
<table class="info-table">
    <tr>
        <td style="vertical-align: top; width: 50%;">
            <h3 class="section-title">From</h3>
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
            <h3 class="section-title">Supplier</h3>
            <p class="customer-name">{{ $supplier->name ?? '-' }}</p>
            @if($supplier && $supplier->contact_person)
                <p class="customer-detail">{{ $supplier->contact_person }}</p>
            @endif
            @if($supplierAddress)
                <p class="customer-detail">{{ $supplierAddress }}</p>
            @endif
            @if($supplierPhones)
                <p class="customer-detail">{{ $supplierPhones }}</p>
            @endif
            @if($supplier && $supplier->email)
                <p class="customer-detail">{{ $supplier->email }}</p>
            @endif
        </td>
    </tr>
</table>
<table class="items-table">
    <thead>
    <tr>
        <th class="text-left">Production</th>
        <th class="text-left">Step</th>
        <th class="text-right" style="width: 110px;">Rate</th>
        <th class="text-right" style="width: 70px;">Qty</th>
        <th class="text-right" style="width: 120px;">Amount</th>
    </tr>
    </thead>
    <tbody>
    @foreach($bill->lines as $line)
        @php
            $productionOrder = $line->productionOrder;
            $variant = $productionOrder?->productVariant;
            $productName = $variant?->product?->name ?? 'Product';
            $variantName = $variant && $variant->name ? ' - ' . $variant->name : '';
            $isPerUnit = $line->type === $perUnit;
        @endphp
        <tr>
            <td>
                <p class="item-name">{{ $productName }}{{ $variantName }}</p>
                <span class="td-step">{{ $productionOrder->code ?? '' }}</span>
            </td>
            <td>
                {{ $line->costType->name ?? 'Step' }}
                @if($line->description)
                    <br><span class="td-step">{{ $line->description }}</span>
                @endif
            </td>
            <td class="td-price">{{ $isPerUnit ? $money($line->unit_amount) : $money($line->amount) }}</td>
            <td class="td-qty">{{ $isPerUnit ? $quantity($line->done_quantity) : 'Batch' }}</td>
            <td class="td-total">{{ $money($line->owed_amount) }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
<div class="totals-container">
    <table class="totals-table">
        <tr>
            <td class="grand-total-label">Total</td>
            <td class="grand-total-value">{{ $money($bill->total) }}</td>
        </tr>
        @if((float)$bill->paid_amount > 0)
            <tr>
                <td class="totals-label" style="padding-top: 16px;">Paid</td>
                <td class="totals-value" style="padding-top: 16px; color: #16a34a; font-weight: bold;">
                    -{{ $money($bill->paid_amount) }}</td>
            </tr>
        @endif
        @if($balanceDue > 0 && (float)$bill->paid_amount > 0)
            <tr class="totals-divider">
                <td colspan="2"></td>
            </tr>
            <tr>
                <td class="grand-total-label" style="font-size: 16px;">Balance Due</td>
                <td class="grand-total-value" style="font-size: 24px; color: #dc2626;">{{ $money($balanceDue) }}</td>
            </tr>
        @endif
    </table>
    <div style="clear: both;"></div>
</div>
@if($bill->remarks)
    <div class="terms-section">
        <h3 class="section-title">Remarks</h3>
        <div class="terms-text">{{ $bill->remarks }}</div>
    </div>
@endif
@if($bill->payments->count() > 0)
    <div style="margin-top: 40px; clear: both; page-break-inside: avoid;">
        <h3 class="section-title">Payments</h3>
        <table class="items-table" style="margin-bottom: 0;">
            <thead>
            <tr>
                <th class="text-left">Date</th>
                <th class="text-left">Method</th>
                <th class="text-left">Reference</th>
                <th class="text-right">Amount</th>
            </tr>
            </thead>
            <tbody>
            @foreach($bill->payments as $payment)
                <tr>
                    <td>{{ $payment->paid_at->format('Y-m-d') }}</td>
                    <td>{{ $payment->payment_method_label }}</td>
                    <td>{{ $payment->reference ?: '-' }}</td>
                    <td class="td-total">{{ $money($payment->amount) }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
</body>
</html>
