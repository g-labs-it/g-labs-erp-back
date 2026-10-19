<?php

namespace App\Services\ActivityLog;

use App\Helpers\ApiExceptionHelper;
use App\Repositories\ActivityLog\ActivityLogRepository;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Activitylog\Models\Activity;

class ActivityLogService
{
    protected ActivityLogRepository $activityLogRepository;

    /**
     * @param ActivityLogRepository $activityLogRepository
     */
    public function __construct(ActivityLogRepository $activityLogRepository)
    {
        $this->activityLogRepository = $activityLogRepository;
    }

    /**
     *
     * Summary: Retrieve all activity logs with pagination
     *
     * @param array|null $search
     * @param int|null $perPage
     * @return LengthAwarePaginator|Collection
     * @throws Exception
     */
    public function index(array|null $search = null, int|null $perPage = null): LengthAwarePaginator|Collection
    {
        try {
            return $this->activityLogRepository->index($search, $perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching activity logs-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Retrieve a specific activity log by ID
     *
     * @param int $activityLogId
     * @return Activity
     * @throws Exception
     */
    public function show(int $activityLogId): Activity
    {
        try {
            return $this->activityLogRepository->show($activityLogId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an activity log-(service): '
            );

            throw $exception;
        }
    }
}
