<?php

namespace App\Http\Controllers\V1\ActivityLog;

use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Services\ActivityLog\ActivityLogService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;

class ActivityLogController extends Controller implements HasMiddleware
{
    protected ActivityLogService $activityLogService;

    /**
     * @param ActivityLogService $activityLogService
     */
    public function __construct(ActivityLogService $activityLogService)
    {
        $this->activityLogService = $activityLogService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view activity log', only: ['index', 'show']),
        ];
    }

    /**
     *
     * Summary: Retrieve all activity logs with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'causer_id', 'date_from', 'date_to']);
            $perPage = $request->input('per_page') ?? null;

            $activityLogs = $this->activityLogService->index($search, $perPage);

            return $this->successResponse(
                data: $activityLogs,
                message: 'Activity logs retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching activity logs-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific activity log by ID
     *
     * @param int $activityLogId
     * @return JsonResponse
     */
    public function show(int $activityLogId): JsonResponse
    {
        try {
            $activityLog = $this->activityLogService->show($activityLogId);

            return $this->successResponse(
                data: $activityLog,
                message: 'Activity log retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an activity log-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
