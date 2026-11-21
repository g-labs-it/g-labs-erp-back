<?php

namespace App\Http\Controllers\V1\Dashboard;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Services\Dashboard\DashboardService;
use Exception;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    protected DashboardService $dashboardService;

    /**
     * @param DashboardService $dashboardService
     */
    public function __construct(DashboardService $dashboardService)
    {
        $this->dashboardService = $dashboardService;
    }

    /**
     *
     * Summary: Retrieve the dashboard of the current tenant; each section follows the user's permissions
     *
     * @return JsonResponse
     */
    public function index(): JsonResponse
    {
        try {
            $dashboard = $this->dashboardService->index();

            return $this->successResponse(
                data: $dashboard,
                message: 'Dashboard retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching the dashboard-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
