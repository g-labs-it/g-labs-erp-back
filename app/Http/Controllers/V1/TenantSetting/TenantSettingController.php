<?php

namespace App\Http\Controllers\V1\TenantSetting;

use App\Constants\LogConstant;
use App\Helpers\ApiExceptionHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\TenantSetting\UpdateTenantSettingRequest;
use App\Services\TenantSetting\TenantSettingService;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Log;
use Throwable;

class TenantSettingController extends Controller implements HasMiddleware
{
    protected TenantSettingService $tenantSettingService;

    /**
     * @param TenantSettingService $tenantSettingService
     */
    public function __construct(TenantSettingService $tenantSettingService)
    {
        $this->tenantSettingService = $tenantSettingService;
    }

    /**
     * @return Middleware[]
     */
    public static function middleware(): array
    {
        return [
            new Middleware('permission:view tenant setting', only: ['show']),
            new Middleware('permission:edit tenant setting', only: ['update']),
        ];
    }

    /**
     *
     * Summary: Retrieve the tenant settings of the current tenant
     *
     * @return JsonResponse
     */
    public function show(): JsonResponse
    {
        try {
            $tenantSetting = $this->tenantSettingService->show();

            return $this->successResponse(
                data: $tenantSetting,
                message: 'Tenant setting retrieved successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant setting-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.',
            );
        }
    }

    /**
     *
     * Summary: Update the tenant settings
     *
     * @param UpdateTenantSettingRequest $request
     * @return JsonResponse
     * @throws Throwable
     */
    public function update(UpdateTenantSettingRequest $request): JsonResponse
    {
        try {
            Log::info('Update request received for tenant setting', [
                'request_data' => $request->except(LogConstant::SENSITIVE_FIELDS),
            ]);

            $tenantSetting = $this->tenantSettingService->update($request->validated());

            return $this->successResponse(
                data: $tenantSetting,
                message: 'Tenant setting updated successfully.'
            );

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant setting-(controller): '
            );

            return $this->errorResponse(
                exception: $exception,
                message: 'Something went wrong.',
            );
        }
    }
}
