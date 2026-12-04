<?php

namespace App\Services\Report;

use App\Constants\OrderConstant;
use App\Constants\OrderPaymentConstant;
use App\Constants\ReportConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Repositories\Order\OrderRepository;
use App\Repositories\Report\ReportRepository;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    protected ReportRepository $reportRepository;
    protected OrderRepository $orderRepository;

    /**
     * @param ReportRepository $reportRepository
     * @param OrderRepository $orderRepository
     */
    public function __construct(ReportRepository $reportRepository, OrderRepository $orderRepository)
    {
        $this->reportRepository = $reportRepository;
        $this->orderRepository = $orderRepository;
    }

    /**
     *
     * Summary: The profit and loss of a period: sales, the cost of what was sold, gross profit, the
     * expenses by category and net profit. A sale counts on the day its items left stock
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     * @throws Exception
     */
    public function profit(string $dateFrom, string $dateTo): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $sales = $this->reportRepository->salesTotals(
                $tenantId,
                $dateFrom,
                $dateTo
            );

            $items = $this->reportRepository->soldItemsCost(
                $tenantId,
                $dateFrom,
                $dateTo
            );

            $customizationCost = $this->reportRepository->soldCustomizationsCost(
                $tenantId,
                $dateFrom,
                $dateTo
            );

            $categories = $this->reportRepository->expensesByCategory(
                $tenantId,
                $dateFrom,
                $dateTo
            )->map(fn($row) => [
                'expense_category_id' => (int)$row->expense_category_id,
                'name' => $row->name,
                'total' => round((float)$row->total, 2),
            ])->values();

            $costOfSales = round($items['cost'] + $customizationCost, 2);
            $grossProfit = round($sales['total'] - $costOfSales, 2);
            $expenses = round((float)$categories->sum('total'), 2);
            $netProfit = round($grossProfit - $expenses, 2);

            return [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sales' => $sales,
                'cost_of_sales' => [
                    'products' => $items['cost'],
                    'customizations' => $customizationCost,
                    'total' => $costOfSales,
                    'uncosted_items' => $items['uncosted'],
                ],
                'gross_profit' => $grossProfit,
                'gross_margin' => $this->margin($grossProfit, $sales['total']),
                'expenses' => [
                    'categories' => $categories->all(),
                    'total' => $expenses,
                ],
                'net_profit' => $netProfit,
                'net_margin' => $this->margin($netProfit, $sales['total']),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the profit report-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Profit per product variant sold in a period, the most profitable first. Sales are the
     * line totals less their share of the order discount; delivery fees aren't a product's
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     * @throws Exception
     */
    public function productProfit(string $dateFrom, string $dateTo): array
    {
        try {
            $products = $this->reportRepository->productSales(
                TenantContextHelper::requireTenantId(),
                $dateFrom,
                $dateTo
            )->map(function ($row) {
                $sales = round((float)$row->sales, 2);
                $cost = round((float)$row->item_cost + (float)$row->customization_cost, 2);
                $profit = round($sales - $cost, 2);

                return [
                    'product_variant_id' => (int)$row->product_variant_id,
                    'product_name' => $row->product_name,
                    'variant_name' => $row->variant_name,
                    'sku' => $row->sku,
                    'quantity' => round((float)$row->quantity, 3),
                    'order_count' => (int)$row->order_count,
                    'sales' => $sales,
                    'cost' => $cost,
                    'profit' => $profit,
                    'margin' => $this->margin($profit, $sales),
                ];
            })->sortByDesc('profit')->values();

            $sales = round((float)$products->sum('sales'), 2);
            $profit = round((float)$products->sum('profit'), 2);

            return [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'products' => $products->all(),
                'totals' => [
                    'quantity' => round((float)$products->sum('quantity'), 3),
                    'sales' => $sales,
                    'cost' => round((float)$products->sum('cost'), 2),
                    'profit' => $profit,
                    'margin' => $this->margin($profit, $sales),
                ],
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the product profit report-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Every payment going out in a period, newest first, with a total per kind: expenses,
     * purchase payments, supplier bill payments and the extra costs of production started in it
     *
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     * @throws Exception
     */
    public function moneyOut(string $dateFrom, string $dateTo): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();
            $timezone = TenantSettingConstant::DEFAULT_TIMEZONE;

            $paymentRow = fn(string $source) => fn($row) => [
                'key' => $source . '-' . $row->id,
                'source' => $source,
                'date' => Carbon::parse($row->date)->toDateString(),
                'title' => $row->title,
                'document_id' => isset($row->document_id) ? (int)$row->document_id : null,
                'document_code' => $row->document_code ?? null,
                'payment_method_label' => OrderPaymentConstant::METHODS[$row->payment_method] ?? null,
                'reference' => $row->reference,
                'note' => $row->note,
                'amount' => round((float)$row->amount, 2),
            ];

            $rows = collect()
                ->concat($this->reportRepository->expensePayments(
                    $tenantId,
                    $dateFrom,
                    $dateTo
                )->map($paymentRow(ReportConstant::MONEY_OUT_EXPENSE)))
                ->concat($this->reportRepository->purchasePayments(
                    $tenantId,
                    $dateFrom,
                    $dateTo
                )->map($paymentRow(ReportConstant::MONEY_OUT_PURCHASE_PAYMENT)))
                ->concat($this->reportRepository->supplierBillPayments(
                    $tenantId,
                    $dateFrom,
                    $dateTo
                )->map($paymentRow(ReportConstant::MONEY_OUT_SUPPLIER_BILL_PAYMENT)))
                ->concat($this->reportRepository->productionExtras(
                    $tenantId,
                    Carbon::parse($dateFrom, $timezone)->startOfDay()->utc()->toDateTimeString(),
                    Carbon::parse($dateTo, $timezone)->endOfDay()->utc()->toDateTimeString()
                )->map(fn($row) => [
                    'key' => ReportConstant::MONEY_OUT_PRODUCTION_EXTRA . '-' . $row->id,
                    'source' => ReportConstant::MONEY_OUT_PRODUCTION_EXTRA,
                    'date' => Carbon::parse($row->started_at, 'UTC')->setTimezone($timezone)->toDateString(),
                    'title' => $row->title,
                    'document_id' => (int)$row->document_id,
                    'document_code' => $row->document_code,
                    'payment_method_label' => null,
                    'reference' => null,
                    'note' => null,
                    'amount' => round((float)$row->amount, 2),
                ]))
                ->sortBy([['date', 'desc'], ['key', 'asc']])
                ->values();

            $sources = collect(ReportConstant::MONEY_OUT_SOURCES)->map(fn($label, $source) => [
                'source' => $source,
                'label' => $label,
                'total' => round((float)$rows->where('source', $source)->sum('amount'), 2),
                'count' => $rows->where('source', $source)->count(),
            ])->values();

            return [
                'date_from' => $dateFrom,
                'date_to' => $dateTo,
                'sources' => $sources->all(),
                'total' => round((float)$rows->sum('amount'), 2),
                'rows' => $rows->all(),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the money out report-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: What the products and raw materials in stock are worth today, at average cost
     *
     * @return array
     * @throws Exception
     */
    public function stockValue(): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();

            $products = $this->reportRepository->productStockValues($tenantId)->map(fn($row) => [
                'id' => (int)$row->id,
                'product_name' => $row->product_name,
                'variant_name' => $row->variant_name,
                'sku' => $row->sku,
                'unit' => $row->unit,
                'stock_quantity' => round((float)$row->stock_quantity, 3),
                'average_cost' => $row->average_cost === null ? null : round((float)$row->average_cost, 4),
                'value' => round((float)$row->value, 2),
            ])->values();

            $rawMaterials = $this->reportRepository->rawMaterialStockValues($tenantId)->map(fn($row) => [
                'id' => (int)$row->id,
                'code' => $row->code,
                'name' => $row->name,
                'unit' => $row->unit,
                'stock_quantity' => round((float)$row->stock_quantity, 3),
                'average_cost' => $row->average_cost === null ? null : round((float)$row->average_cost, 4),
                'value' => round((float)$row->value, 2),
            ])->values();

            $productsTotal = round((float)$products->sum('value'), 2);
            $rawMaterialsTotal = round((float)$rawMaterials->sum('value'), 2);

            return [
                'products_total' => $productsTotal,
                'raw_materials_total' => $rawMaterialsTotal,
                'total' => round($productsTotal + $rawMaterialsTotal, 2),
                'uncosted_count' => $products->whereNull('average_cost')->count()
                    + $rawMaterials->whereNull('average_cost')->count(),
                'products' => $products->all(),
                'raw_materials' => $rawMaterials->all(),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the stock value report-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The profit on one order. Once its items have left stock they cost what they left at;
     * before that (pending) they are estimated at today's average cost
     *
     * @param int $orderId
     * @return array
     * @throws Exception
     */
    public function orderProfit(int $orderId): array
    {
        try {
            $order = $this->orderRepository->show(
                TenantContextHelper::requireTenantId(),
                $orderId
            );

            $isSold = in_array($order->status, OrderConstant::STOCK_HOLDING_STATUSES, true);

            $batches = $isSold ? $this->heldBatches($order->id) : collect();

            $items = $this->reportRepository->orderItemCosts($order->id)->map(function ($row) use ($isSold, $batches) {
                $itemCost = $isSold
                    ? (float)$row->item_cost
                    : (float)$row->quantity * (float)$row->average_cost;
                $customizationCost = (float)$row->customization_cost;
                $cost = round($itemCost + $customizationCost, 2);

                return [
                    'order_item_id' => (int)$row->id,
                    'product_name' => $row->product_name,
                    'variant_name' => $row->variant_name,
                    'sku' => $row->sku,
                    'quantity' => round((float)$row->quantity, 3),
                    'line_total' => round((float)$row->line_total, 2),
                    'product_cost' => round($itemCost, 2),
                    'customization_cost' => round($customizationCost, 2),
                    'cost' => $cost,
                    'profit' => round((float)$row->line_total - $cost, 2),
                    'batches' => $batches->get($row->product_variant_id, []),
                ];
            })->values();

            $cost = round((float)$items->sum('cost'), 2);
            $total = round((float)$order->total, 2);
            $profit = round($total - $cost, 2);

            return [
                'order_id' => $order->id,
                'is_sold' => $isSold,
                'is_estimate' => !$isSold,
                'items' => $items->all(),
                'subtotal' => round((float)$order->subtotal, 2),
                'discount' => round((float)$order->discount, 2),
                'delivery_fee' => round((float)$order->delivery_fee, 2),
                'total' => $total,
                'cost' => $cost,
                'profit' => $profit,
                'margin' => $this->margin($profit, $total),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while working out the order profit-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The batches a sold order holds each variant from, keyed by variant: code, quantity and
     * cost per batch. Units put back into the batch a taken batch was merged into are taken off that
     * taken batch
     *
     * @param int $orderId
     * @return Collection
     * @throws Exception
     */
    private function heldBatches(int $orderId): Collection
    {
        $rows = $this->reportRepository->orderBatches($orderId);
        $mergedInto = $this->reportRepository->mergedBatchTargets(
            $rows->pluck('product_variant_id')->unique()->values()->all()
        );

        return $rows->groupBy('product_variant_id')->map(function ($variantRows) use ($mergedInto) {
            $held = $variantRows->map(fn($row) => [
                'product_batch_id' => $row->product_batch_id !== null ? (int)$row->product_batch_id : null,
                'code' => $row->code,
                'quantity' => (float)$row->quantity,
                'cost' => (float)$row->cost,
            ])->values()->all();

            foreach ($held as $returnIndex => $returned) {
                if ($returned['quantity'] >= 0 || $returned['product_batch_id'] === null) {
                    continue;
                }

                foreach ($held as $takenIndex => $taken) {
                    if ($taken['quantity'] <= 0 || $taken['product_batch_id'] === null) {
                        continue;
                    }

                    $batchId = $taken['product_batch_id'];
                    $guard = 0;
                    while (isset($mergedInto[$batchId]) && $mergedInto[$batchId] !== $returned['product_batch_id']
                        && $guard++ < 50) {
                        $batchId = $mergedInto[$batchId];
                    }

                    if (($mergedInto[$batchId] ?? null) !== $returned['product_batch_id']) {
                        continue;
                    }

                    $quantity = min($taken['quantity'], -$held[$returnIndex]['quantity']);
                    $unitCost = $held[$returnIndex]['cost'] / $held[$returnIndex]['quantity'];

                    $held[$takenIndex]['quantity'] -= $quantity;
                    $held[$takenIndex]['cost'] -= $quantity * $unitCost;
                    $held[$returnIndex]['quantity'] += $quantity;
                    $held[$returnIndex]['cost'] += $quantity * $unitCost;
                }
            }

            return collect($held)
                ->filter(fn($batch) => $batch['quantity'] > 0.0005)
                ->map(fn($batch) => [
                    'product_batch_id' => $batch['product_batch_id'],
                    'code' => $batch['code'],
                    'quantity' => round($batch['quantity'], 3),
                    'unit_cost' => round($batch['cost'] / $batch['quantity'], 4),
                    'cost' => round($batch['cost'], 2),
                ])
                ->values()
                ->all();
        });
    }

    /**
     *
     * Summary: A profit as a percentage of the sales it came from (null with no sales)
     *
     * @param float $profit
     * @param float $sales
     * @return float|null
     */
    private function margin(float $profit, float $sales): float|null
    {
        return $sales > 0 ? round($profit / $sales * 100, 1) : null;
    }
}
