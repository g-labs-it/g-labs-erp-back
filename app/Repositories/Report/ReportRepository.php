<?php

namespace App\Repositories\Report;

use App\Constants\OrderConstant;
use App\Constants\ProductionOrderConstant;
use App\Constants\StockMovementConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\Order;
use Exception;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportRepository
{
    /**
     *
     * Summary: Total the sales of the orders sold in a period: their count, product sales (after line
     * discounts), order discounts, delivery fees and order totals
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array
     * @throws Exception
     */
    public function salesTotals(int $tenantId, string $dateFrom, string $dateTo): array
    {
        try {
            $row = $this->soldOrders($tenantId, $dateFrom, $dateTo)
                ->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(subtotal), 0) AS subtotal, '
                    . 'COALESCE(SUM(discount), 0) AS discount, COALESCE(SUM(delivery_fee), 0) AS delivery_fee, '
                    . 'COALESCE(SUM(total), 0) AS total')
                ->first();

            return [
                'order_count' => (int)$row->order_count,
                'subtotal' => round((float)$row->subtotal, 2),
                'discount' => round((float)$row->discount, 2),
                'delivery_fee' => round((float)$row->delivery_fee, 2),
                'total' => round((float)$row->total, 2),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling sales-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The cost of the products sold in a period, from the orders' stock movements (the
     * average cost when each left stock, less any put back), and how many sales moved without a cost
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return array{cost: float, uncosted: int}
     * @throws Exception
     */
    public function soldItemsCost(int $tenantId, string $dateFrom, string $dateTo): array
    {
        try {
            $row = $this->orderMovements($this->soldOrders($tenantId, $dateFrom, $dateTo)->select('id'))
                ->selectRaw('COALESCE(SUM(-quantity * COALESCE(unit_cost, 0)), 0) AS cost, '
                    . 'COALESCE(SUM(CASE WHEN type = ? AND COALESCE(unit_cost, 0) = 0 THEN 1 ELSE 0 END), 0) '
                    . 'AS uncosted',
                    [StockMovementConstant::TYPE_SALE])
                ->first();

            return [
                'cost' => round((float)$row->cost, 2),
                'uncosted' => (int)$row->uncosted,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while costing sold items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The cost of the customizations on the orders sold in a period
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return float
     * @throws Exception
     */
    public function soldCustomizationsCost(int $tenantId, string $dateFrom, string $dateTo): float
    {
        try {
            $cost = DB::table('order_item_customizations')
                ->join('order_items', 'order_items.id', '=', 'order_item_customizations.order_item_id')
                ->whereIn('order_items.order_id', $this->soldOrders($tenantId, $dateFrom, $dateTo)->select('id'))
                ->sum(DB::raw('COALESCE(order_item_customizations.unit_cost, 0) * order_item_customizations.quantity'));

            return round((float)$cost, 2);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while costing sold customizations-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Per product variant sold in a period: quantity, orders, sales (line totals less their
     * share of the order discount), product cost and customization cost
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     * @throws Exception
     */
    public function productSales(int $tenantId, string $dateFrom, string $dateTo): Collection
    {
        try {
            $soldOrderIds = $this->soldOrders($tenantId, $dateFrom, $dateTo)->select('id');

            $movementCosts = $this->orderMovements($soldOrderIds)
                ->selectRaw('reference_id AS order_id, product_variant_id, '
                    . 'SUM(-quantity * COALESCE(unit_cost, 0)) AS item_cost')
                ->groupBy('reference_id', 'product_variant_id');

            $customizationCosts = DB::table('order_item_customizations')
                ->selectRaw('order_item_id, SUM(COALESCE(unit_cost, 0) * quantity) AS customization_cost')
                ->groupBy('order_item_id');

            return DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('order_items.order_id', $soldOrderIds)
                ->leftJoinSub($movementCosts, 'movement_costs', function ($join) {
                    $join->on('movement_costs.order_id', '=', 'order_items.order_id')
                        ->on('movement_costs.product_variant_id', '=', 'order_items.product_variant_id');
                })
                ->leftJoinSub($customizationCosts, 'customization_costs', function ($join) {
                    $join->on('customization_costs.order_item_id', '=', 'order_items.id');
                })
                ->selectRaw('order_items.product_variant_id, MAX(order_items.product_name) AS product_name, '
                    . 'MAX(order_items.variant_name) AS variant_name, MAX(order_items.sku) AS sku, '
                    . 'SUM(order_items.quantity) AS quantity, COUNT(DISTINCT order_items.order_id) AS order_count, '
                    . 'SUM(order_items.line_total * CASE WHEN orders.subtotal > 0 '
                    . 'THEN 1 - orders.discount / orders.subtotal ELSE 1 END) AS sales, '
                    . 'SUM(COALESCE(movement_costs.item_cost, 0)) AS item_cost, '
                    . 'SUM(COALESCE(customization_costs.customization_cost, 0)) AS customization_cost')
                ->groupBy('order_items.product_variant_id')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching product sales-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: An order's items with what they cost: from its stock movements once sold, else the
     * variant's current average cost (an estimate), and the cost of each item's customizations
     *
     * @param int $orderId
     * @return Collection
     * @throws Exception
     */
    public function orderItemCosts(int $orderId): Collection
    {
        try {
            $movementCosts = $this->orderMovements([$orderId])
                ->selectRaw('product_variant_id, SUM(-quantity * COALESCE(unit_cost, 0)) AS item_cost, '
                    . 'COUNT(*) AS moves')
                ->groupBy('product_variant_id');

            $customizationCosts = DB::table('order_item_customizations')
                ->selectRaw('order_item_id, SUM(COALESCE(unit_cost, 0) * quantity) AS customization_cost')
                ->groupBy('order_item_id');

            return DB::table('order_items')
                ->where('order_items.order_id', '=', $orderId)
                ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
                ->leftJoinSub($movementCosts, 'movement_costs', function ($join) {
                    $join->on('movement_costs.product_variant_id', '=', 'order_items.product_variant_id');
                })
                ->leftJoinSub($customizationCosts, 'customization_costs', function ($join) {
                    $join->on('customization_costs.order_item_id', '=', 'order_items.id');
                })
                ->orderBy('order_items.position')
                ->get([
                    'order_items.id',
                    'order_items.product_variant_id',
                    'order_items.product_name',
                    'order_items.variant_name',
                    'order_items.sku',
                    'order_items.quantity',
                    'order_items.line_total',
                    'product_variants.average_cost',
                    'movement_costs.item_cost',
                    'movement_costs.moves',
                    'customization_costs.customization_cost',
                ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while costing an order\'s items-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: An order's sales and sale returns per variant and batch: the units taken less those put
     * back, and what they cost. A return into the batch a taken batch was merged into shows as a negative
     * row of that batch. Stock taken before batches existed has a null batch
     *
     * @param int $orderId
     * @return Collection
     * @throws Exception
     */
    public function orderBatches(int $orderId): Collection
    {
        try {
            return $this->orderMovements([$orderId])
                ->leftJoin('product_batches', 'product_batches.id', '=', 'stock_movements.product_batch_id')
                ->groupBy(
                    'stock_movements.product_variant_id',
                    'stock_movements.product_batch_id',
                    'product_batches.code',
                    'product_batches.merged_into_id'
                )
                ->orderBy('stock_movements.product_batch_id')
                ->get([
                    'stock_movements.product_variant_id',
                    'stock_movements.product_batch_id',
                    'product_batches.code',
                    'product_batches.merged_into_id',
                    DB::raw('SUM(-stock_movements.quantity) AS quantity'),
                    DB::raw('SUM(-stock_movements.quantity * COALESCE(stock_movements.unit_cost, 0)) AS cost'),
                ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an order\'s batches-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The batch each merged batch of the given variants went into
     *
     * @param array $productVariantIds
     * @return array<int, int>
     * @throws Exception
     */
    public function mergedBatchTargets(array $productVariantIds): array
    {
        try {
            return DB::table('product_batches')
                ->whereIn('product_variant_id', $productVariantIds)
                ->whereNotNull('merged_into_id')
                ->pluck('merged_into_id', 'id')
                ->map(fn($mergedIntoId) => (int)$mergedIntoId)
                ->all();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching merged batches-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Total the expenses of a period per category
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     * @throws Exception
     */
    public function expensesByCategory(int $tenantId, string $dateFrom, string $dateTo): Collection
    {
        try {
            return DB::table('expenses')
                ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
                ->where('expenses.tenant_id', '=', $tenantId)
                ->whereNull('expenses.deleted_at')
                ->whereBetween('expenses.expense_date', [$dateFrom, $dateTo])
                ->selectRaw('expenses.expense_category_id, expense_categories.name, SUM(expenses.amount) AS total')
                ->groupBy('expenses.expense_category_id', 'expense_categories.name')
                ->orderByDesc('total')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling expenses by category-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The expenses of a period, as money out rows
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     * @throws Exception
     */
    public function expensePayments(int $tenantId, string $dateFrom, string $dateTo): Collection
    {
        try {
            return DB::table('expenses')
                ->join('expense_categories', 'expense_categories.id', '=', 'expenses.expense_category_id')
                ->where('expenses.tenant_id', '=', $tenantId)
                ->whereNull('expenses.deleted_at')
                ->whereBetween('expenses.expense_date', [$dateFrom, $dateTo])
                ->get([
                    'expenses.id',
                    'expenses.expense_date AS date',
                    'expenses.amount',
                    'expenses.payment_method',
                    'expenses.reference',
                    'expenses.remarks AS note',
                    'expense_categories.name AS title',
                ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching expense payments-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The supplier payments on purchases in a period, as money out rows
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     * @throws Exception
     */
    public function purchasePayments(int $tenantId, string $dateFrom, string $dateTo): Collection
    {
        try {
            return DB::table('purchase_payments')
                ->join('purchases', 'purchases.id', '=', 'purchase_payments.purchase_id')
                ->leftJoin('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
                ->where('purchase_payments.tenant_id', '=', $tenantId)
                ->whereNull('purchase_payments.deleted_at')
                ->whereBetween('purchase_payments.paid_at', [$dateFrom, $dateTo])
                ->get([
                    'purchase_payments.id',
                    'purchase_payments.paid_at AS date',
                    'purchase_payments.amount',
                    'purchase_payments.payment_method',
                    'purchase_payments.reference',
                    'purchase_payments.description AS note',
                    'purchases.id AS document_id',
                    'purchases.code AS document_code',
                    'suppliers.name AS title',
                ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching purchase payments-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The payments on supplier bills in a period, as money out rows
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Collection
     * @throws Exception
     */
    public function supplierBillPayments(int $tenantId, string $dateFrom, string $dateTo): Collection
    {
        try {
            return DB::table('supplier_bill_payments')
                ->join('supplier_bills', 'supplier_bills.id', '=', 'supplier_bill_payments.supplier_bill_id')
                ->leftJoin('suppliers', 'suppliers.id', '=', 'supplier_bills.supplier_id')
                ->where('supplier_bill_payments.tenant_id', '=', $tenantId)
                ->whereNull('supplier_bill_payments.deleted_at')
                ->whereBetween('supplier_bill_payments.paid_at', [$dateFrom, $dateTo])
                ->get([
                    'supplier_bill_payments.id',
                    'supplier_bill_payments.paid_at AS date',
                    'supplier_bill_payments.amount',
                    'supplier_bill_payments.payment_method',
                    'supplier_bill_payments.reference',
                    'supplier_bill_payments.description AS note',
                    'supplier_bills.id AS document_id',
                    'supplier_bills.code AS document_code',
                    'suppliers.name AS title',
                ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching supplier bill payments-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The extra costs of production orders started in a period (between two UTC times) that
     * weren't cancelled, as money out rows
     *
     * @param int $tenantId
     * @param string $startedFrom
     * @param string $startedTo
     * @return Collection
     * @throws Exception
     */
    public function productionExtras(int $tenantId, string $startedFrom, string $startedTo): Collection
    {
        try {
            return DB::table('production_order_extra_costs')
                ->join(
                    'production_orders',
                    'production_orders.id',
                    '=',
                    'production_order_extra_costs.production_order_id'
                )
                ->where('production_orders.tenant_id', '=', $tenantId)
                ->whereNull('production_orders.deleted_at')
                ->whereIn('production_orders.status', [
                    ProductionOrderConstant::STATUS_IN_PROGRESS,
                    ProductionOrderConstant::STATUS_COMPLETED,
                ])
                ->whereBetween('production_orders.started_at', [$startedFrom, $startedTo])
                ->get([
                    'production_order_extra_costs.id',
                    'production_orders.started_at',
                    'production_order_extra_costs.amount',
                    'production_order_extra_costs.description AS title',
                    'production_orders.id AS document_id',
                    'production_orders.code AS document_code',
                ]);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching production extra costs-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The product variants in stock with their value at average cost
     *
     * @param int $tenantId
     * @return Collection
     * @throws Exception
     */
    public function productStockValues(int $tenantId): Collection
    {
        try {
            return DB::table('product_variants')
                ->join('products', 'products.id', '=', 'product_variants.product_id')
                ->where('product_variants.tenant_id', '=', $tenantId)
                ->whereNull('product_variants.deleted_at')
                ->whereNull('products.deleted_at')
                ->where('product_variants.stock_quantity', '>', 0)
                ->selectRaw('product_variants.id, products.name AS product_name, '
                    . 'product_variants.name AS variant_name, '
                    . 'product_variants.sku, products.unit, product_variants.stock_quantity, '
                    . 'product_variants.average_cost, '
                    . 'product_variants.stock_quantity * COALESCE(product_variants.average_cost, 0) AS value')
                ->orderByDesc('value')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while valuing product stock-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The raw materials in stock with their value at average cost
     *
     * @param int $tenantId
     * @return Collection
     * @throws Exception
     */
    public function rawMaterialStockValues(int $tenantId): Collection
    {
        try {
            return DB::table('raw_materials')
                ->where('tenant_id', '=', $tenantId)
                ->whereNull('deleted_at')
                ->where('stock_quantity', '>', 0)
                ->selectRaw('id, code, name, unit, stock_quantity, average_cost, '
                    . 'stock_quantity * COALESCE(average_cost, 0) AS value')
                ->orderByDesc('value')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while valuing raw material stock-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The tenant's orders sold in a period: holding stock (confirmed up to delivered) with
     * their sold date in it. Cancelled and returned orders are left out
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return Builder
     */
    private function soldOrders(int $tenantId, string $dateFrom, string $dateTo): Builder
    {
        return DB::table('orders')
            ->where('tenant_id', '=', $tenantId)
            ->whereNull('deleted_at')
            ->whereIn('status', OrderConstant::STOCK_HOLDING_STATUSES)
            ->whereBetween('sold_at', [$dateFrom, $dateTo]);
    }

    /**
     *
     * Summary: The sale and sale return stock movements of some orders
     *
     * @param Builder|array $orderIds
     * @return Builder
     */
    private function orderMovements(Builder|array $orderIds): Builder
    {
        return DB::table('stock_movements')
            ->where('reference_type', '=', Order::class)
            ->whereIn('reference_id', $orderIds)
            ->whereIn('type', [StockMovementConstant::TYPE_SALE, StockMovementConstant::TYPE_SALE_RETURN]);
    }
}
