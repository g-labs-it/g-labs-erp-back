<?php

namespace App\Http\Controllers\V1\Tenant;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Tenant\StoreTenantRequest;
use App\Http\Requests\Tenant\UpdateTenantRequest;
use App\Services\Tenant\TenantService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class TenantController extends Controller implements HasMiddleware
{
    protected TenantService $tenantService;

    /**
     * @param TenantService $tenantService
     */
    public function __construct(TenantService $tenantService)
    {
        $this->tenantService = $tenantService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view tenant', only: ['index', 'show']),
            new Middleware('permission:create tenant', only: ['store']),
            new Middleware('permission:edit tenant', only: ['update']),
            new Middleware('permission:delete tenant', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all tenants with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['search', 'status', 'subscription_plan']);
            $perPage = $request->input('per_page') ?? null;

            $tenants = $this->tenantService->index($search, $perPage);

            return $this->successResponse(
                data: $tenants,
                message: 'Tenants retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching tenants-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific tenant by ID
     *
     * @param int $tenantId
     * @return JsonResponse
     */
    public function show(int $tenantId): JsonResponse
    {
        try {
            $tenant = $this->tenantService->show($tenantId);

            return $this->successResponse(
                data: $tenant,
                message: 'Tenant retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new tenant
     *
     * @param StoreTenantRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreTenantRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for tenant', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $tenant = $this->tenantService->store($request->validated());

            return $this->successResponse(
                data: $tenant,
                message: 'Tenant created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a tenant-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the tenant
     *
     * @param UpdateTenantRequest $request
     * @param int $tenantId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateTenantRequest $request, int $tenantId): JsonResponse
    {
        try {
            Log::info('Update request received for tenant: ' . $tenantId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $tenant = $this->tenantService->update($tenantId, $request->validated());

            return $this->successResponse(
                data: $tenant,
                message: 'Tenant updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the tenant
     *
     * @param int $tenantId
     * @return JsonResponse
     */
    public function destroy(int $tenantId): JsonResponse
    {
        try {
            Log::info('Tenant delete request received: ' . $tenantId);

            $this->tenantService->destroy($tenantId);

            return $this->successResponse(
                message: 'Tenant deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the tenant-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
