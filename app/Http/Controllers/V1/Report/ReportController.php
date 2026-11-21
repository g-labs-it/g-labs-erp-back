<?php

namespace App\Http\Controllers\V1\Report;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Report\ReportPeriodRequest;
use App\Services\Report\ReportService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ReportController extends Controller implements HasMiddleware
{
    protected ReportService $reportService;

    /**
     * @param ReportService $reportService
     */
    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view profit report'),
        ];
    }

    /**
     *
     * Summary: Retrieve the profit report
     *
     * @param ReportPeriodRequest $request
     * @return JsonResponse
     */
    public function profit(ReportPeriodRequest $request): JsonResponse
    {
        try {
            $report = $this->reportService->profit(
                dateFrom: $request->validated('date_from'),
                dateTo: $request->validated('date_to')
            );

            return $this->successResponse(
                data: $report,
                message: 'Profit report retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the profit report-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve the product profit report
     *
     * @param ReportPeriodRequest $request
     * @return JsonResponse
     */
    public function productProfit(ReportPeriodRequest $request): JsonResponse
    {
        try {
            $report = $this->reportService->productProfit(
                dateFrom: $request->validated('date_from'),
                dateTo: $request->validated('date_to')
            );

            return $this->successResponse(
                data: $report,
                message: 'Product profit report retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the product profit report-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve the money out report
     *
     * @param ReportPeriodRequest $request
     * @return JsonResponse
     */
    public function moneyOut(ReportPeriodRequest $request): JsonResponse
    {
        try {
            $report = $this->reportService->moneyOut(
                dateFrom: $request->validated('date_from'),
                dateTo: $request->validated('date_to')
            );

            return $this->successResponse(
                data: $report,
                message: 'Money out report retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the money out report-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve the stock value report
     *
     * @return JsonResponse
     */
    public function stockValue(): JsonResponse
    {
        try {
            $report = $this->reportService->stockValue();

            return $this->successResponse(
                data: $report,
                message: 'Stock value report retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while building the stock value report-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve the profit on an order
     *
     * @param int $orderId
     * @return JsonResponse
     */
    public function orderProfit(int $orderId): JsonResponse
    {
        try {
            $report = $this->reportService->orderProfit($orderId);

            return $this->successResponse(
                data: $report,
                message: 'Order profit retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while working out the order profit-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
