<?php

namespace App\Http\Controllers\V1\TenantIntegration;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\TenantIntegration\StoreTenantIntegrationRequest;
use App\Http\Requests\TenantIntegration\UpdateTenantIntegrationRequest;
use App\Services\TenantIntegration\TenantIntegrationService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class TenantIntegrationController extends Controller implements HasMiddleware
{
    protected TenantIntegrationService $tenantIntegrationService;

    /**
     * @param TenantIntegrationService $tenantIntegrationService
     */
    public function __construct(TenantIntegrationService $tenantIntegrationService)
    {
        $this->tenantIntegrationService = $tenantIntegrationService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view tenant integration', only: ['index', 'show']),
            new Middleware('permission:create tenant integration', only: ['store']),
            new Middleware('permission:edit tenant integration', only: ['update']),
            new Middleware('permission:delete tenant integration', only: ['destroy']),
        ];
    }

    /**
     *
     * Summary: Retrieve all tenant integrations with pagination
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $search = $request->only(['provider', 'is_active']);
            $perPage = $request->input('per_page') ?? null;

            $tenantIntegrations = $this->tenantIntegrationService->index($search, $perPage);

            return $this->successResponse(
                data: $tenantIntegrations,
                message: 'Tenant integrations retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching tenant integrations-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Retrieve a specific tenant integration by ID
     *
     * @param int $tenantIntegrationId
     * @return JsonResponse
     */
    public function show(int $tenantIntegrationId): JsonResponse
    {
        try {
            $tenantIntegration = $this->tenantIntegrationService->show($tenantIntegrationId);

            return $this->successResponse(
                data: $tenantIntegration,
                message: 'Tenant integration retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant integration-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Store a new tenant integration
     *
     * @param StoreTenantIntegrationRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function store(StoreTenantIntegrationRequest $request): JsonResponse
    {
        try {
            Log::info('Store request received for tenant integration', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $tenantIntegration = $this->tenantIntegrationService->store($request->validated());

            return $this->successResponse(
                data: $tenantIntegration,
                message: 'Tenant integration created successfully.',
                statusCode: 201
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while creating a tenant integration-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Update the tenant integration
     *
     * @param UpdateTenantIntegrationRequest $request
     * @param int $tenantIntegrationId
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateTenantIntegrationRequest $request, int $tenantIntegrationId): JsonResponse
    {
        try {
            Log::info('Update request received for tenant integration: ' . $tenantIntegrationId, [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $tenantIntegration = $this->tenantIntegrationService->update($tenantIntegrationId, $request->validated());

            return $this->successResponse(
                data: $tenantIntegration,
                message: 'Tenant integration updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant integration-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }

    /**
     *
     * Summary: Delete the tenant integration
     *
     * @param int $tenantIntegrationId
     * @return JsonResponse
     */
    public function destroy(int $tenantIntegrationId): JsonResponse
    {
        try {
            Log::info('Tenant integration delete request received: ' . $tenantIntegrationId);

            $this->tenantIntegrationService->destroy($tenantIntegrationId);

            return $this->successResponse(
                message: 'Tenant integration deleted successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while deleting the tenant integration-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.'
            );
        }
    }
}
