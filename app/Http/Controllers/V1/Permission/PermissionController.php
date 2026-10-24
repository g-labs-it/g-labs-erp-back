<?php

namespace App\Http\Controllers\V1\Permission;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Permission\StorePermissionRequest;
use App\Http\Requests\Permission\UpdatePermissionRequest;
use App\Services\Permission\PermissionService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class PermissionController extends Controller implements HasMiddleware
{
    protected PermissionService $permissionService;

    /**
     * @param PermissionService $permissionService
     */
    public function __construct(PermissionService $permissionService)
    {
        $this->permissionService = $permissionService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view permission', only: ['index', 'show']),
            new Middleware('permission:create permission', only: ['store']),
            new Middleware('permission:edit permission', only: ['update']),
            new Middleware('permission:delete permission', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all permissions with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search']);
            $perPage = $request->input('per_page') ?? null;

            $permissions = $this->permissionService->index($search, $perPage);

            return $this->successResponse(
                data: $permissions,
                message: 'Permissions retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching permissions-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific permission by ID
     *
     * @param int $permissionId
     * @return JsonResponse
     */
    public function show(int $permissionId): JsonResponse
    {
        try {
            $permission = $this->permissionService->show($permissionId);

            return $this->successResponse(
                data: $permission,
                message: 'Permission retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a permission-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new permission
     *
     * @param StorePermissionRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StorePermissionRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for permission', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $permission = $this->permissionService->store($request->validated());

            return $this->successResponse(
                data: $permission,
                message: 'Permission created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a permission-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the permission
     *
     * @param UpdatePermissionRequest $request
     * @param int $permissionId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdatePermissionRequest $request, int $permissionId): JsonResponse
    {
        try {
            Log::info('Update request received for permission: ' . $permissionId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $permission = $this->permissionService->update($permissionId, $request->validated());

            return $this->successResponse(
                data: $permission,
                message: 'Permission updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the permission-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the permission
     *
     * @param int $permissionId
     * @return JsonResponse
     */
    public function destroy(int $permissionId): JsonResponse
    {
        try {
            Log::info('Permission delete request received: ' . $permissionId);

            $this->permissionService->destroy($permissionId);

            return $this->successResponse(
                message: 'Permission deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the permission-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
