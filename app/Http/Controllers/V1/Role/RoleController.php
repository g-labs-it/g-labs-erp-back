<?php

namespace App\Http\Controllers\V1\Role;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Services\Role\RoleService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class RoleController extends Controller implements HasMiddleware
{
    protected RoleService $roleService;

    /**
     * @param RoleService $roleService
     */
    public function __construct(RoleService $roleService)
    {
        $this->roleService = $roleService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view role', only: ['index', 'show']),
            new Middleware('permission:create role', only: ['store']),
            new Middleware('permission:edit role', only: ['update']),
            new Middleware('permission:delete role', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all roles with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search']);
            $perPage = $request->input('per_page') ?? null;

            $roles = $this->roleService->index($search, $perPage);

            return $this->successResponse(
                data: $roles,
                message: 'Roles retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching roles-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific role by ID
     *
     * @param int $roleId
     * @return JsonResponse
     */
    public function show(int $roleId): JsonResponse
    {
        try {
            $role = $this->roleService->show($roleId);

            return $this->successResponse(
                data: $role,
                message: 'Role retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a role-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new role
     *
     * @param StoreRoleRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreRoleRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for role', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $role = $this->roleService->store($request->validated());

            return $this->successResponse(
                data: $role,
                message: 'Role created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a role-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the role
     *
     * @param UpdateRoleRequest $request
     * @param int $roleId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateRoleRequest $request, int $roleId): JsonResponse
    {
        try {
            Log::info('Update request received for role: ' . $roleId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $role = $this->roleService->update($roleId, $request->validated());

            return $this->successResponse(
                data: $role,
                message: 'Role updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the role-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the role
     *
     * @param int $roleId
     * @return JsonResponse
     */
    public function destroy(int $roleId): JsonResponse
    {
        try {
            Log::info('Role delete request received: ' . $roleId);

            $this->roleService->destroy($roleId);

            return $this->successResponse(
                message: 'Role deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the role-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
