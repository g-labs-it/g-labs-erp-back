<?php

namespace App\Repositories\Dashboard;

use App\Constants\DashboardConstant;
use App\Constants\OrderConstant;
use App\Constants\RawMaterialConstant;
use App\Helpers\ApiExceptionHelper;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductionOrder;
use App\Models\RawMaterial;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class DashboardRepository
{
    /**
     *
     * Summary: The number of open orders in each status
     *
     * @param int $tenantId
     * @return array<int, int>
     * @throws Exception
     */
    public function orderStatusCounts(int $tenantId): array
    {
        try {
            return Order::where('tenant_id', '=', $tenantId)
                ->whereIn('status', DashboardConstant::OPEN_ORDER_STATUSES)
                ->selectRaw('status, COUNT(*) AS order_count')
                ->groupBy('status')
                ->pluck('order_count', 'status')
                ->map(fn($count) => (int)$count)
                ->all();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting orders by status-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number and value of the orders created in a period, cancelled ones left out
     *
     * @param int $tenantId
     * @param string $createdFrom
     * @param string $createdTo
     * @return array{count: int, total: float}
     * @throws Exception
     */
    public function ordersCreated(int $tenantId, string $createdFrom, string $createdTo): array
    {
        try {
            $row = Order::where('tenant_id', '=', $tenantId)
                ->where('status', '!=', OrderConstant::STATUS_CANCELLED)
                ->whereBetween('created_at', [$createdFrom, $createdTo])
                ->selectRaw('COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS order_total')
                ->first();

            return [
                'count' => (int)$row->order_count,
                'total' => round((float)$row->order_total, 2),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting new orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number of orders, cancelled ones left out, in all and created since a moment
     *
     * @param int $tenantId
     * @param string $createdFrom
     * @return array{total: int, since: int}
     * @throws Exception
     */
    public function orderCounts(int $tenantId, string $createdFrom): array
    {
        try {
            $row = Order::where('tenant_id', '=', $tenantId)
                ->where('status', '!=', OrderConstant::STATUS_CANCELLED)
                ->selectRaw('COUNT(*) AS total_count, COALESCE(SUM(created_at >= ?), 0) AS since_count', [$createdFrom])
                ->first();

            return [
                'total' => (int)$row->total_count,
                'since' => (int)$row->since_count,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number of customers, in all and added since a moment
     *
     * @param int $tenantId
     * @param string $createdFrom
     * @return array{total: int, since: int}
     * @throws Exception
     */
    public function customerCounts(int $tenantId, string $createdFrom): array
    {
        try {
            $row = Customer::where('tenant_id', '=', $tenantId)
                ->selectRaw('COUNT(*) AS total_count, COALESCE(SUM(created_at >= ?), 0) AS since_count', [$createdFrom])
                ->first();

            return [
                'total' => (int)$row->total_count,
                'since' => (int)$row->since_count,
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting customers-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The orders still being prepared that are collected (or delivered) on or before a date,
     * soonest first
     *
     * @param int $tenantId
     * @param string $dueBy
     * @param int $limit
     * @return Collection
     * @throws Exception
     */
    public function dueOrders(int $tenantId, string $dueBy, int $limit): Collection
    {
        try {
            return $this->dueOrdersQuery($tenantId, $dueBy)
                ->select([
                    'id', 'code', 'status', 'recipient_name', 'delivery_method',
                    'delivery_date', 'total', 'payment_method', 'payment_status',
                ])
                ->orderBy('delivery_date')
                ->orderBy('id')
                ->limit($limit)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching due orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number of orders still being prepared that are collected (or delivered) on or
     * before a date
     *
     * @param int $tenantId
     * @param string $dueBy
     * @return int
     * @throws Exception
     */
    public function dueOrdersCount(int $tenantId, string $dueBy): int
    {
        try {
            return $this->dueOrdersQuery($tenantId, $dueBy)->count();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting due orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The orders sold on each day of a period: their count and total, by sold date, the same
     * orders the profit report counts as sales
     *
     * @param int $tenantId
     * @param string $dateFrom
     * @param string $dateTo
     * @return SupportCollection
     * @throws Exception
     */
    public function dailySales(int $tenantId, string $dateFrom, string $dateTo): SupportCollection
    {
        try {
            return DB::table('orders')
                ->where('tenant_id', '=', $tenantId)
                ->whereNull('deleted_at')
                ->whereIn('status', OrderConstant::STOCK_HOLDING_STATUSES)
                ->whereBetween('sold_at', [$dateFrom, $dateTo])
                ->selectRaw('sold_at, COUNT(*) AS order_count, COALESCE(SUM(total), 0) AS sales')
                ->groupBy('sold_at')
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while totalling daily sales-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The latest orders
     *
     * @param int $tenantId
     * @param int $limit
     * @return Collection
     * @throws Exception
     */
    public function recentOrders(int $tenantId, int $limit): Collection
    {
        try {
            return Order::with('customer:id,code,name')
                ->where('tenant_id', '=', $tenantId)
                ->select([
                    'id', 'customer_id', 'code', 'status', 'recipient_name',
                    'delivery_method', 'total', 'payment_method', 'payment_status', 'created_at',
                ])
                ->orderBy('id', 'DESC')
                ->limit($limit)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching recent orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The number of production orders still being made, in each status
     *
     * @param int $tenantId
     * @return array<int, int>
     * @throws Exception
     */
    public function productionStatusCounts(int $tenantId): array
    {
        try {
            return ProductionOrder::where('tenant_id', '=', $tenantId)
                ->whereIn('status', DashboardConstant::OPEN_PRODUCTION_STATUSES)
                ->selectRaw('status, COUNT(*) AS production_count')
                ->groupBy('status')
                ->pluck('production_count', 'status')
                ->map(fn($count) => (int)$count)
                ->all();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while counting production orders by status-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The production orders still being made for orders collected (or delivered) on or
     * before a date, soonest first
     *
     * @param int $tenantId
     * @param string $dueBy
     * @param int $limit
     * @return Collection
     * @throws Exception
     */
    public function dueProductionOrders(int $tenantId, string $dueBy, int $limit): Collection
    {
        try {
            return ProductionOrder::with([
                'productVariant:id,product_id,sku,name,deleted_at',
                'productVariant.product:id,name,unit,deleted_at',
                'order:id,code,customer_id,status,delivery_method,delivery_date,deleted_at',
                'order.customer:id,code,name',
            ])
                ->where('production_orders.tenant_id', '=', $tenantId)
                ->whereIn('production_orders.status', DashboardConstant::OPEN_PRODUCTION_STATUSES)
                ->join('orders', 'orders.id', '=', 'production_orders.order_id')
                ->whereNull('orders.deleted_at')
                ->whereNotNull('orders.delivery_date')
                ->where('orders.delivery_date', '<=', $dueBy)
                ->select('production_orders.*')
                ->orderBy('orders.delivery_date')
                ->orderBy('production_orders.id')
                ->limit($limit)
                ->get();

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching due production orders-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The active raw materials at or below their reorder level, the lowest (against the
     * level) first, and how many there are
     *
     * @param int $tenantId
     * @param int $limit
     * @return array{count: int, items: Collection}
     * @throws Exception
     */
    public function lowStockRawMaterials(int $tenantId, int $limit): array
    {
        try {
            $query = RawMaterial::where('tenant_id', '=', $tenantId)
                ->where('is_active', '=', RawMaterialConstant::ACTIVE)
                ->whereNotNull('reorder_level')
                ->whereColumn('stock_quantity', '<=', 'reorder_level');

            return [
                'count' => (clone $query)->count(),
                'items' => $query
                    ->select(['id', 'code', 'name', 'unit', 'stock_quantity', 'reorder_level'])
                    ->orderByRaw('stock_quantity - reorder_level')
                    ->orderBy('id')
                    ->limit($limit)
                    ->get(),
            ];

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching low stock raw materials-(repository): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The orders still being prepared that are collected (or delivered) on or before a date
     *
     * @param int $tenantId
     * @param string $dueBy
     * @return Builder
     */
    private function dueOrdersQuery(int $tenantId, string $dueBy): Builder
    {
        return Order::where('tenant_id', '=', $tenantId)
            ->whereIn('status', DashboardConstant::COLLECTION_ALERT_STATUSES)
            ->whereNotNull('delivery_date')
            ->where('delivery_date', '<=', $dueBy);
    }
}
