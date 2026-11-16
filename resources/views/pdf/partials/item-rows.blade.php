{{--
    The item rows of the invoice and quotation tables. A line's customizations (printing, extras)
    are listed under it. With $combine, the per-unit ones are folded into the product's price and
    named under it instead, and only the one-time (setup) charges stay as their own rows.
    Each group's totals still add up to the line total: the product row shows what is left of it.

    Expects: $items, $combine, $hasNotesColumn, $lineDiscountsEnabled, $money, $quantity, $isPercentage
--}}
<style>
    .items-table tr.has-customizations td {
        border-bottom: none;
        padding-bottom: 6px;
    }

    .items-table tr.customization-row td {
        padding-top: 0;
        padding-bottom: 6px;
        border-bottom: none;
        font-size: 11px;
        color: #64748b;
    }

    .items-table tr.customization-row.last td {
        padding-bottom: 16px;
        border-bottom: 1px solid #f1f5f9;
    }

    .customization-name {
        margin: 0;
        padding-left: 12px;
    }

    .customization-summary {
        margin: 2px 0 0;
        font-size: 11px;
        color: #64748b;
    }
</style>
@foreach($items as $item)
    @php
        $customizationLines = $item->customizations;
        $perUnitLines = $combine
            ? $customizationLines->where('charge_type', \App\Constants\CustomizationConstant::CHARGE_PER_UNIT)
            : collect();
        $customizationRows = $combine
            ? $customizationLines->where('charge_type', \App\Constants\CustomizationConstant::CHARGE_ONCE)->values()
            : $customizationLines->values();
        $productPrice = round((float)$item->unit_price + (float)$perUnitLines->sum('unit_price'), 2);
        $productTotal = round((float)$item->line_total - (float)$customizationRows->sum('amount'), 2);
        $productSummary = $perUnitLines
            ->map(fn($line) => $line->name . ($line->details ? ' (' . $line->details . ')' : ''))
            ->implode(', ');
    @endphp
    <tr class="{{ $customizationRows->isNotEmpty() ? 'has-customizations' : '' }}">
        <td>
            <p class="item-name">{{ $item->product_name }}</p>
            @if($productSummary !== '')
                <p class="customization-summary">With {{ $productSummary }}</p>
            @endif
        </td>
        @if($hasNotesColumn)
            <td>{{ $item->variant_name }}</td>
        @endif
        <td class="td-price">{{ $money($productPrice) }}</td>
        <td class="td-qty">{{ $quantity($item->quantity) }}</td>
        @if($lineDiscountsEnabled)
            <td class="td-discount">
                @if((float)$item->discount > 0)
                    {{-- A percentage is of the product and its customizations, so it is only shown alone --}}
                    @if($isPercentage($item->discount_type) && $customizationLines->isEmpty())
                        <span class="discount-percentage">(* {{ (float)$item->discount_value }}%)</span>
                    @endif
                    -{{ $money($item->discount) }}
                @else
                    -
                @endif
            </td>
        @endif
        <td class="td-total">{{ $money($productTotal) }}</td>
    </tr>
    @foreach($customizationRows as $line)
        <tr class="customization-row {{ $loop->last ? 'last' : '' }}">
            <td>
                <p class="customization-name">
                    + {{ $line->name }}{{ $line->charge_type === \App\Constants\CustomizationConstant::CHARGE_ONCE ? ' (setup)' : '' }}
                </p>
            </td>
            @if($hasNotesColumn)
                <td>{{ $line->details }}</td>
            @endif
            <td class="td-price">{{ $money($line->unit_price) }}</td>
            <td class="td-qty">{{ $quantity($line->quantity) }}</td>
            @if($lineDiscountsEnabled)
                <td class="td-discount"></td>
            @endif
            <td class="td-total">{{ $money($line->amount) }}</td>
        </tr>
    @endforeach
@endforeach
