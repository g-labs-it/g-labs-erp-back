<?php

namespace App\Repositories\ActivityLog;

use App\Helpers\ApiExceptionHelper;
use Exception;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Spatie\Activitylog\Models\Activity;

class ActivityLogRepository
{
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
            $query = Activity::with(['causer', 'subject'])->orderBy('id', 'DESC');

            if ($search) {
                foreach ($search as $filterKey => $filterValue) {
                    if ($filterValue === null || $filterValue === '') {
                        continue;
                    }

                    switch ($filterKey) {
                        case 'causer_id':
                            $query->where('causer_id', '=', $filterValue);
                            break;

                        case 'date_from':
                            $query->whereDate('created_at', '>=', $filterValue);
                            break;

                        case 'date_to':
                            $query->whereDate('created_at', '<=', $filterValue);
                            break;

                        case 'search':
                            $query->where(function ($q) use ($filterValue) {
                                $q->where('description', 'like', '%' . $filterValue . '%')
                                    ->orWhere('log_name', 'like', '%' . $filterValue . '%');
                            });
                            break;
                    }
                }
            }

            if ($perPage === null) {
                return $query->get();
            }

            return $query->paginate($perPage);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching activity logs-(repository): '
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
            return Activity::findOrFail($activityLogId);

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching an activity log-(repository): '
            );

            throw $exception;
        }
    }
}
