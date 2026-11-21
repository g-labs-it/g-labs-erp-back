<?php

namespace App\Services\Dashboard;

use App\Constants\DashboardConstant;
use App\Constants\TenantSettingConstant;
use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Repositories\Dashboard\DashboardRepository;
use Exception;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardService
{
    protected DashboardRepository $dashboardRepository;

    /**
     * @param DashboardRepository $dashboardRepository
     */
    public function __construct(DashboardRepository $dashboardRepository)
    {
        $this->dashboardRepository = $dashboardRepository;
    }

    /**
     *
     * Summary: The dashboard of the current tenant. Each section is only included when the user may
     * see that module: orders (view order), customers (view customer), production (view production
     * order) and raw materials (view raw material)
     *
     * @return array
     * @throws Exception
     */
    public function index(): array
    {
        try {
            $tenantId = TenantContextHelper::requireTenantId();
            $user = Auth::user();

            $today = now(TenantSettingConstant::DEFAULT_TIMEZONE);
            $dueBy = $today->copy()->addDays(DashboardConstant::COLLECTION_ALERT_DAYS)->toDateString();

            $dashboard = [
                'today' => $today->toDateString(),
                'due_by' => $dueBy,
                'collection_alert_days' => DashboardConstant::COLLECTION_ALERT_DAYS,
                'orders' => null,
                'customers' => null,
                'production' => null,
                'raw_materials' => null,
            ];

            if ($user->can('view order')) {
                $dashboard['orders'] = $this->orders($tenantId, $today->copy(), $dueBy);
            }

            if ($user->can('view customer')) {
                $dashboard['customers'] = $this->dashboardRepository->customerCounts(
                    tenantId: $tenantId,
                    createdFrom: $this->monthStartUtc($today)
                );
            }

            if ($user->can('view production order')) {
                $dashboard['production'] = [
                    'status_counts' => (object)$this->dashboardRepository->productionStatusCounts($tenantId),
                    'due' => $this->dashboardRepository->dueProductionOrders(
                        tenantId: $tenantId,
                        dueBy: $dueBy,
                        limit: DashboardConstant::LIST_LIMIT
                    ),
                ];
            }

            if ($user->can('view raw material')) {
                $dashboard['raw_materials'] = [
                    'low_stock' => $this->dashboardRepository->lowStockRawMaterials(
                        tenantId: $tenantId,
                        limit: DashboardConstant::LIST_LIMIT
                    ),
                ];
            }

            return $dashboard;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the dashboard-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: The orders section: today's new orders, the number of orders in all and this month,
     * open orders by status, orders due soon, the
     * daily sales of the last SALES_TREND_DAYS days (every day listed, zero when nothing sold) and
     * the latest orders
     *
     * @param int $tenantId
     * @param Carbon $today
     * @param string $dueBy
     * @return array
     * @throws Exception
     */
    private function orders(int $tenantId, Carbon $today, string $dueBy): array
    {
        $createdToday = $this->dashboardRepository->ordersCreated(
            tenantId: $tenantId,
            createdFrom: $today->copy()->startOfDay()->utc()->toDateTimeString(),
            createdTo: $today->copy()->endOfDay()->utc()->toDateTimeString()
        );

        $trendFrom = $today->copy()->subDays(DashboardConstant::SALES_TREND_DAYS - 1)->startOfDay();

        $salesByDay = $this->dashboardRepository->dailySales(
            tenantId: $tenantId,
            dateFrom: $trendFrom->toDateString(),
            dateTo: $today->toDateString()
        )->keyBy(fn($row) => substr((string)$row->sold_at, 0, 10));

        $salesTrend = [];

        for ($day = $trendFrom->copy(); $day->lte($today); $day->addDay()) {
            $row = $salesByDay->get($day->toDateString());

            $salesTrend[] = [
                'date' => $day->toDateString(),
                'order_count' => $row ? (int)$row->order_count : 0,
                'sales' => $row ? round((float)$row->sales, 2) : 0,
            ];
        }

        return [
            'created_today' => $createdToday,
            'counts' => $this->dashboardRepository->orderCounts(
                tenantId: $tenantId,
                createdFrom: $this->monthStartUtc($today)
            ),
            'status_counts' => (object)$this->dashboardRepository->orderStatusCounts($tenantId),
            'due_count' => $this->dashboardRepository->dueOrdersCount($tenantId, $dueBy),
            'due' => $this->dashboardRepository->dueOrders(
                tenantId: $tenantId,
                dueBy: $dueBy,
                limit: DashboardConstant::LIST_LIMIT
            ),
            'sales_trend' => $salesTrend,
            'recent' => $this->dashboardRepository->recentOrders(
                tenantId: $tenantId,
                limit: DashboardConstant::LIST_LIMIT
            ),
        ];
    }

    /**
     *
     * Summary: The start of the current Sri Lanka month as a UTC timestamp, for comparing with created_at
     *
     * @param Carbon $today
     * @return string
     */
    private function monthStartUtc(Carbon $today): string
    {
        return $today->copy()->startOfMonth()->utc()->toDateTimeString();
    }
}
