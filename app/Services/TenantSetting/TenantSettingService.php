<?php

namespace App\Services\TenantSetting;

use App\Helpers\ApiExceptionHelper;
use App\Helpers\TenantContextHelper;
use App\Models\TenantSetting;
use App\Repositories\TenantSetting\TenantSettingRepository;
use Exception;
use Illuminate\Support\Facades\Auth;

class TenantSettingService
{
    protected TenantSettingRepository $tenantSettingRepository;

    /**
     * @param TenantSettingRepository $tenantSettingRepository
     */
    public function __construct(TenantSettingRepository $tenantSettingRepository)
    {
        $this->tenantSettingRepository = $tenantSettingRepository;
    }

    /**
     *
     * Summary: Retrieve the tenant settings of the current tenant
     *
     * @return TenantSetting
     * @throws Exception
     */
    public function show(): TenantSetting
    {
        try {
            $tenantSetting = $this->tenantSettingRepository->show(TenantContextHelper::requireTenantId());

            $tenantSetting->refresh()->load('updatedBy:id,name');

            return $tenantSetting;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while fetching a tenant setting-(service): '
            );

            throw $exception;
        }
    }

    /**
     *
     * Summary: Update the tenant settings
     *
     * @param array $tenantSettingData
     * @return TenantSetting
     * @throws Exception
     */
    public function update(array $tenantSettingData): TenantSetting
    {
        try {
            $tenantSetting = $this->tenantSettingRepository->show(TenantContextHelper::requireTenantId());

            $tenantSettingData['updated_by'] = Auth::id() ?? null;

            $tenantSetting = $this->tenantSettingRepository->update($tenantSetting, $tenantSettingData);

            $tenantSetting->load('updatedBy:id,name');

            return $tenantSetting;

        } catch (Exception $exception) {
            ApiExceptionHelper::throw(
                exception: $exception,
                message: 'An error occurred while updating the tenant setting-(service): '
            );

            throw $exception;
        }
    }
}
